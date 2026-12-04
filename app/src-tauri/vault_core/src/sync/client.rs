use serde::{Deserialize, Serialize};
use sha2::{Digest, Sha256};
use std::time::Duration;

fn null_to_empty<'de, D: serde::Deserializer<'de>>(d: D) -> Result<String, D::Error> {
    Ok(Option::<String>::deserialize(d)?.unwrap_or_default())
}

fn bool_from_any<'de, D: serde::Deserializer<'de>>(d: D) -> Result<bool, D::Error> {
    let value = serde_json::Value::deserialize(d)?;
    Ok(match value {
        serde_json::Value::Bool(value) => value,
        serde_json::Value::Number(value) => value.as_i64().unwrap_or_default() != 0,
        serde_json::Value::String(value) => matches!(value.as_str(), "1" | "true" | "TRUE"),
        _ => false,
    })
}

#[derive(Debug, Clone, Serialize, Deserialize)] pub struct LoginResponse { pub token: String, pub device: DeviceInfo, pub user: UserInfo }
#[derive(Debug, Clone, Serialize, Deserialize)] pub struct DeviceInfo { pub id: String, pub name: String }
#[derive(Debug, Clone, Serialize, Deserialize)] pub struct UserInfo { pub id: String, #[serde(default)] pub email: String, #[serde(default)] pub name: String }
#[derive(Debug, Clone, Serialize, Deserialize)] pub struct RemoteVault { pub id: String, pub name: String, #[serde(default, deserialize_with="bool_from_any")] pub e2ee: bool, #[serde(default)] pub key_check: Option<String> }
#[derive(Debug, Clone, Serialize)]
pub struct RemoteManifestItem {
    pub path: String,
    pub hash: String,
    pub size: i64,
    pub mtime: i64,
    pub version: i64,
    pub deleted: bool,
}

impl<'de> serde::Deserialize<'de> for RemoteManifestItem {
    fn deserialize<D: serde::Deserializer<'de>>(deserializer: D) -> Result<Self, D::Error> {
        #[derive(Deserialize)]
        struct RawItem {
            #[serde(alias = "path_id")]
            path: String,
            #[serde(default, deserialize_with = "null_to_empty")]
            hash: String,
            #[serde(default)]
            size: i64,
            #[serde(default)]
            mtime: i64,
            #[serde(default)]
            version: Option<i64>,
            #[serde(default, deserialize_with = "bool_from_any")]
            deleted: bool,
            #[serde(default)]
            op: Option<String>,
        }
        let raw = RawItem::deserialize(deserializer)?;
        let deleted = raw.deleted || raw.op.as_deref() == Some("delete");
        let version = raw.version.unwrap_or(if deleted { 0 } else { 1 });
        Ok(Self {
            path: raw.path,
            hash: raw.hash,
            size: raw.size,
            mtime: raw.mtime,
            version,
            deleted,
        })
    }
}
#[derive(Debug, Clone, Serialize, Deserialize)] pub struct RemoteManifestResponse { #[serde(alias="next_cursor")] pub cursor: i64, #[serde(default, alias="changes")] pub items: Option<Vec<RemoteManifestItem>>, #[serde(default)] pub has_more: bool, #[serde(default)] pub total_notes: i64 }
#[derive(Debug, Clone, Serialize, Deserialize)] pub struct PushChangeItem { #[serde(rename="path_id")] pub path: String, pub hash: String, pub size: i64, #[serde(default)] pub mtime: i64, pub base_version: i64, pub deleted: bool }
#[derive(Debug, Clone, Serialize, Deserialize)] pub struct PushResultItem { pub path: String, pub status: String, pub version: i64, pub server_hash: Option<String>, pub server_mtime: Option<i64> }
#[derive(Debug, Clone, Serialize, Deserialize)] pub struct PushResponse { pub results: Vec<PushResultItem>, pub new_cursor: i64 }
#[derive(Debug, Clone, Serialize, Deserialize)] pub struct BlobResponse { pub hash: String, pub size: i64 }
#[derive(Debug, Clone, Serialize, Deserialize)] pub struct ServerConfig { pub max_chunk_bytes: usize, pub blob_ttl_days: i64, pub registration_mode: String, pub server_version: String }

pub struct SyncClient { client: reqwest::blocking::Client, server_url: String, token: String }

#[cfg(test)]
mod tests {
    use super::{RemoteVault, SyncClient};

    #[test]
    fn accepts_sqlite_boolean_values_from_vault_api() {
        let vault: RemoteVault = serde_json::from_str(
            r#"{"id":"vlt_1","name":"Notes","e2ee":1,"key_check":null}"#,
        ).expect("SQLite boolean representation should deserialize");
        assert!(vault.e2ee);
    }

    #[test]
    fn detects_timeout_and_transient_errors_case_insensitively() {
        assert!(SyncClient::is_timeout_error("Upload request failed while sending chunk 0: reqwest::Error { kind: Request, source: TimedOut }"));
        assert!(SyncClient::is_timeout_error("operation timed out"));
        assert!(!SyncClient::is_timeout_error("HTTP 413 payload too large"));

        assert!(SyncClient::is_transient_error("source: TimedOut"));
        assert!(SyncClient::is_transient_error("The server is busy. [HTTP 429] ()"));
        assert!(SyncClient::is_transient_error("Upload request failed while finishing: connection reset"));
        assert!(!SyncClient::is_transient_error("The upload is too large [HTTP 413] ()"));
        assert!(!SyncClient::is_transient_error("The hosting server rejected [HTTP 406] ()"));
    }

    #[test]
    fn put_blob_handles_deduplicated_upload_response() {
        use std::io::{Read, Write};
        use std::net::TcpListener;

        let listener = TcpListener::bind("127.0.0.1:0").unwrap();
        let addr = listener.local_addr().unwrap();

        let handle = std::thread::spawn(move || {
            let (mut stream, _) = listener.accept().unwrap();
            let mut buf = [0u8; 4096];
            let _ = stream.read(&mut buf);
            let body = r#"{"deduplicated":true,"blob":{"id":1}}"#;
            let resp = format!(
                "HTTP/1.1 200 OK\r\nContent-Type: application/json\r\nContent-Length: {}\r\nConnection: close\r\n\r\n{}",
                body.len(),
                body
            );
            stream.write_all(resp.as_bytes()).unwrap();
        });

        let client = SyncClient::new(format!("http://{}", addr), "tok_123".into());
        let res = client.put_blob(b"hello world", "01M8YQV8P9EM915JEM4CH8PBH4", "dev_1", 65536);
        handle.join().unwrap();
        let blob = res.expect("deduplicated upload should succeed");
        assert_eq!(blob.size, 11);
    }
}

impl SyncClient {
    pub fn new(server_url: String, token: String) -> Self {
        let client = reqwest::blocking::Client::builder()
            .http1_only()
            .connect_timeout(Duration::from_secs(20))
            .timeout(Duration::from_secs(120))
            .pool_idle_timeout(Duration::from_secs(10))
            .tcp_keepalive(Duration::from_secs(30))
            .build()
            .unwrap_or_else(|_| reqwest::blocking::Client::new());
        Self {
            client,
            server_url: server_url.trim_end_matches('/').to_string(),
            token,
        }
    }
    fn auth(&self, req: reqwest::blocking::RequestBuilder) -> reqwest::blocking::RequestBuilder {
        req.header("Authorization", format!("Bearer {}", self.token))
            .header("Accept", "application/json")
    }
    fn is_timeout_error(err: &str) -> bool {
        let lower = err.to_ascii_lowercase();
        lower.contains("timed out") || lower.contains("timedout")
    }
    fn is_transient_error(err: &str) -> bool {
        Self::is_timeout_error(err)
            || err.contains("Upload request failed")
            || err.contains("HTTP 429")
            || err.contains("HTTP 502")
            || err.contains("HTTP 503")
            || err.contains("HTTP 504")
    }
    fn retry<T, F: FnMut() -> Result<T, String>>(&self, mut f: F) -> Result<T, String> { let mut delay=150; for attempt in 0..4 { match f(){Ok(v)=>return Ok(v),Err(e) if attempt<3=>{std::thread::sleep(Duration::from_millis(delay));delay*=2;let _=e;},Err(e)=>return Err(e)}} Err("request failed".into()) }
    fn retry_transient<T, F: FnMut() -> Result<T, String>>(&self, mut f: F) -> Result<T, String> {
        let mut delay = 250;
        for attempt in 0..4 {
            match f() {
                Ok(v) => return Ok(v),
                Err(e) if attempt < 3 && Self::is_transient_error(&e) => {
                    std::thread::sleep(Duration::from_millis(delay));
                    delay *= 2;
                }
                Err(e) => return Err(e),
            }
        }
        Err("request failed".into())
    }
    fn error(resp: reqwest::blocking::Response, action: &str) -> String { let status=resp.status(); let body=resp.text().unwrap_or_default(); let plain=if status.as_u16()==401{"The server rejected your sign-in. Please sign in again."}else if status.as_u16()==404{"That sync resource was not found."}else if status.as_u16()==406{"The hosting server rejected this upload request. Noty will try a smaller chunk."}else if status.as_u16()==410{"This file was purged from the relay and must be re-uploaded by another device."}else if status.as_u16()==413{"The upload is too large for this server request."}else if status.as_u16()==429{"The server is busy. Try again in a moment."}else{"The sync server returned an error."}; format!("{} {} [HTTP {}] ({})", plain, action, status.as_u16(), body.chars().take(160).collect::<String>()) }
    pub fn test_server(server_url: &str) -> Result<ServerConfig, String> { let base=server_url.trim_end_matches('/'); let c=reqwest::blocking::Client::builder().http1_only().connect_timeout(Duration::from_secs(10)).timeout(Duration::from_secs(15)).build().map_err(|e|e.to_string())?; let h=c.get(format!("{}/api/v1/health",base)).header("Accept","application/json").send().map_err(|_|"Cannot reach this server. Check the URL and your connection.".to_string())?; if !h.status().is_success(){return Err("This URL did not respond as a Noty sync server.".into())} let r=c.get(format!("{}/api/v1/config",base)).header("Accept","application/json").send().map_err(|_|"The server health check passed, but its configuration could not be read.".to_string())?; if !r.status().is_success(){return Err(Self::error(r,"while reading server configuration"))} r.json().map_err(|_|"The server returned an unreadable configuration.".into()) }
    pub fn login(server_url:&str,email:&str,password:&str,device_name:&str)->Result<LoginResponse,String>{Self::auth_request(server_url,"login",serde_json::json!({"email":email,"password":password,"device_name":device_name,"platform":std::env::consts::OS}))}
    pub fn register(server_url:&str,email:&str,password:&str,device_name:&str,invite_code:Option<&str>)->Result<LoginResponse,String>{Self::auth_request(server_url,"register",serde_json::json!({"email":email,"password":password,"device_name":device_name,"platform":std::env::consts::OS,"invite_code":invite_code}))}
    fn auth_request(server_url:&str,endpoint:&str,payload:serde_json::Value)->Result<LoginResponse,String>{let c=reqwest::blocking::Client::builder().http1_only().connect_timeout(Duration::from_secs(15)).timeout(Duration::from_secs(30)).build().unwrap_or_else(|_|reqwest::blocking::Client::new());let r=c.post(format!("{}/api/v1/{}",server_url.trim_end_matches('/'),endpoint)).header("Accept","application/json").json(&payload).send().map_err(|e|format!("Could not contact the sync server: {:?}",e))?;if !r.status().is_success(){return Err(Self::error(r,"during authentication"))}let raw:serde_json::Value=r.json().map_err(|_|"The server returned an invalid sign-in response.".to_string())?;Ok(LoginResponse{token:raw["token"].as_str().unwrap_or_default().to_string(),device:DeviceInfo{id:raw["device_id"].as_str().unwrap_or_default().to_string(),name:payload["device_name"].as_str().unwrap_or_default().to_string()},user:UserInfo{id:raw["user"]["id"].as_str().unwrap_or_default().to_string(),email:raw["user"]["email"].as_str().unwrap_or_default().to_string(),name:raw["user"]["name"].as_str().unwrap_or_default().to_string()}})}
    pub fn list_vaults(&self)->Result<Vec<RemoteVault>,String>{self.retry(||{let r=self.auth(self.client.get(format!("{}/api/v1/vaults",self.server_url))).send().map_err(|_|"Could not list remote vaults.".to_string())?;if !r.status().is_success(){return Err(Self::error(r,"while listing vaults"))}r.json().map_err(|_|"The server returned invalid vault data.".into())})}
    pub fn create_vault(&self,name:&str)->Result<RemoteVault,String>{let r=self.auth(self.client.post(format!("{}/api/v1/vaults",self.server_url))).json(&serde_json::json!({"name":name,"e2ee":true})).send().map_err(|_|"Could not create the remote vault.".to_string())?;if !r.status().is_success(){return Err(Self::error(r,"while creating a vault"))}r.json().map_err(|_|"The server returned invalid vault data.".into())}
    pub fn get_manifest(&self,vault_id:&str,since:i64)->Result<RemoteManifestResponse,String>{self.get_manifest_limit(vault_id,since,500)}
    pub fn get_manifest_limit(&self,vault_id:&str,since:i64,limit:usize)->Result<RemoteManifestResponse,String>{self.retry(||{let r=self.auth(self.client.get(format!("{}/api/v1/vaults/{}/manifest?since={}&limit={}",self.server_url,vault_id,since,limit))).send().map_err(|_|"Could not fetch remote changes.".to_string())?;if !r.status().is_success(){return Err(Self::error(r,"while fetching changes"))}r.json().map_err(|_|"The server returned invalid change data.".into())})}
    pub fn push(&self,vault_id:&str,changes:Vec<PushChangeItem>)->Result<PushResponse,String>{if changes.is_empty(){return Ok(PushResponse{results:vec![],new_cursor:0})}let r=self.retry_transient(||{let r=self.auth(self.client.post(format!("{}/api/v1/vaults/{}/push",self.server_url,vault_id))).json(&serde_json::json!({"files":&changes})).send().map_err(|e|format!("Could not push local changes: {:?}",e))?;if !r.status().is_success(){return Err(Self::error(r,"while pushing changes"))}Ok(r)})?;let v:serde_json::Value=r.json().map_err(|_|"The server returned invalid push data.".to_string())?;let empty=Vec::new();let results=v["accepted"].as_array().unwrap_or(&empty).iter().map(|x|PushResultItem{path:x["path_id"].as_str().unwrap_or_default().to_string(),status:"applied".into(),version:x["version"].as_i64().unwrap_or(0),server_hash:x["hash"].as_str().map(str::to_string),server_mtime:None}).collect();Ok(PushResponse{results,new_cursor:v["next_cursor"].as_i64().unwrap_or(0)})}
    pub fn get_blob(&self,hash:&str,vault_id:&str)->Result<Vec<u8>,String>{self.retry(||{let r=self.auth(self.client.get(format!("{}/api/v1/blobs/{}?vault={}",self.server_url,hash,vault_id))).send().map_err(|_|"Could not download a synced file.".to_string())?;if r.status().as_u16()==410{return Err("BLOB_PURGED".into())}if !r.status().is_success(){return Err(Self::error(r,"while downloading a file"))}r.bytes().map(|b|b.to_vec()).map_err(|_|"Could not read the downloaded file.".into())})}
    pub fn put_blob(&self,data:&[u8],vault_id:&str,device_id:&str,max_chunk:usize)->Result<BlobResponse,String>{let mut size=max_chunk.max(65536).min(256*1024).min(data.len().max(1));loop{match self.put_blob_chunks(data,vault_id,device_id,size){Ok(v)=>return Ok(v),Err(e) if (e.contains("HTTP 406")||e.contains("HTTP 413")||Self::is_timeout_error(&e))&&size>65536=>size/=2,Err(e)=>return Err(e)}}}
    fn put_blob_chunks(&self,data:&[u8],vault_id:&str,device_id:&str,chunk_size:usize)->Result<BlobResponse,String>{
        let hash=hex::encode(Sha256::digest(data));
        let chunks=(data.len()+chunk_size-1)/chunk_size;
        let open_body: serde_json::Value = self.retry_transient(|| {
            let r = self.auth(self.client.post(format!("{}/api/v1/uploads",self.server_url)))
                .json(&serde_json::json!({"vault":vault_id,"hash":&hash,"size":data.len(),"chunk_size":chunk_size,"total_chunks":chunks}))
                .send()
                .map_err(|e|format!("Upload request failed while opening a resumable upload: {:?}",e))?;
            if !r.status().is_success(){return Err(Self::error(r,"while opening an upload"))}
            r.json::<serde_json::Value>().map_err(|e|format!("Invalid upload response: {:?}",e))
        })?;
        if open_body["deduplicated"].as_bool() == Some(true) {
            return Ok(BlobResponse { hash, size: data.len() as i64 });
        }
        let id = open_body["id"].as_i64().ok_or("Invalid upload id")?;
        for (n,chunk) in data.chunks(chunk_size).enumerate(){
            let chunk_hex = hex::encode(chunk);
            self.retry_transient(|| {
                let r = self.auth(self.client.post(format!("{}/api/v1/uploads/{}/chunk/{}",self.server_url,id,n)))
                    .header("X-Device-Id",device_id)
                    .json(&serde_json::json!({"chunk_hex":&chunk_hex}))
                    .send()
                    .map_err(|e|format!("Upload request failed while sending chunk {}: {:?}",n,e))?;
                if !r.status().is_success(){return Err(Self::error(r,"while sending an upload chunk"))}
                Ok(())
            })?;
        }
        self.retry_transient(|| {
            let r = self.auth(self.client.post(format!("{}/api/v1/uploads/{}/finish",self.server_url,id)))
                .send()
                .map_err(|e|format!("Upload request failed while finishing: {:?}",e))?;
            if !r.status().is_success(){return Err(Self::error(r,"while finishing an upload"))}
            Ok(())
        })?;
        Ok(BlobResponse{hash,size:data.len() as i64})
    }
    pub fn ack(&self,vault:&str,cursor:i64)->Result<(),String>{let r=self.auth(self.client.post(format!("{}/api/v1/vaults/{}/ack",self.server_url,vault))).json(&serde_json::json!({"cursor":cursor})).send().map_err(|_|"Could not acknowledge changes.".to_string())?;if r.status().is_success(){Ok(())}else{Err(Self::error(r,"while acknowledging changes"))}}
    pub fn start_session(&self,vault:&str)->Result<i64,String>{let r=self.auth(self.client.post(format!("{}/api/v1/sync-sessions",self.server_url))).json(&serde_json::json!({"vault":vault})).send().map_err(|_|"Could not start a sync session.".to_string())?;if !r.status().is_success(){return Err(Self::error(r,"while starting a sync session"))}let body=r.json::<serde_json::Value>().map_err(|_|"The server returned an invalid sync session.".to_string())?;Ok(body["id"].as_i64().unwrap_or(0))}
    pub fn finish_session(&self,id:i64,status:&str,pushed:usize,pulled:usize,conflicts:usize,bytes:u64)->Result<(),String>{let r=self.auth(self.client.patch(format!("{}/api/v1/sync-sessions/{}",self.server_url,id))).json(&serde_json::json!({"status":status,"files_pushed":pushed,"files_pulled":pulled,"conflicts":conflicts,"bytes":bytes})).send().map_err(|_|"Could not finish a sync session.".to_string())?;if r.status().is_success(){Ok(())}else{Err(Self::error(r,"while recording sync history"))}}
    pub fn blob_request(&self,vault:&str,hash:&str)->Result<(),String>{let r=self.auth(self.client.post(format!("{}/api/v1/vaults/{}/blob-requests",self.server_url,vault))).json(&serde_json::json!({"hash":hash})).send().map_err(|_|"Could not request a missing file.".to_string())?;if r.status().is_success(){Ok(())}else{Err(Self::error(r,"while requesting a missing file"))}}
    pub fn blob_requests(&self,vault:&str)->Result<Vec<String>,String>{let r=self.auth(self.client.get(format!("{}/api/v1/vaults/{}/blob-requests",self.server_url,vault))).send().map_err(|_|"Could not list missing-file requests.".to_string())?;if !r.status().is_success(){return Err(Self::error(r,"while listing missing-file requests"))}let rows:Vec<serde_json::Value>=r.json().map_err(|_|"The server returned invalid missing-file requests.".to_string())?;Ok(rows.into_iter().filter_map(|row|row["hash"].as_str().map(str::to_string)).collect())}
    pub fn logout(&self)->Result<(),String>{let r=self.auth(self.client.post(format!("{}/api/v1/logout",self.server_url))).send().map_err(|_|"Could not sign out from the sync server.".to_string())?;if r.status().is_success(){Ok(())}else{Err(Self::error(r,"while signing out"))}}
    pub fn delete_account(&self)->Result<(),String>{let r=self.auth(self.client.delete(format!("{}/api/v1/me",self.server_url))).send().map_err(|_|"Could not delete server data.".to_string())?;if r.status().is_success(){Ok(())}else{Err(Self::error(r,"while deleting server data"))}}
    pub fn history(&self,vault: &str)->Result<Vec<serde_json::Value>,String>{let r=self.auth(self.client.get(format!("{}/api/v1/sync-history?vault={}&limit=50",self.server_url,vault))).send().map_err(|_|"Could not load sync history.".to_string())?;if !r.status().is_success(){return Err(Self::error(r,"while loading sync history"))}r.json().map_err(|_|"The server returned invalid sync history.".into())}
}
