package com.noty.app

import android.content.Intent
import android.net.Uri
import android.os.Bundle
import android.provider.DocumentsContract
import android.view.View
import android.webkit.JavascriptInterface
import android.webkit.WebView
import androidx.activity.enableEdgeToEdge
import androidx.activity.result.contract.ActivityResultContracts
import androidx.core.view.ViewCompat
import androidx.core.view.WindowInsetsCompat
import java.io.File
import android.security.keystore.KeyGenParameterSpec
import android.security.keystore.KeyProperties
import android.util.Base64
import java.security.KeyStore
import java.security.SecureRandom
import javax.crypto.Cipher
import javax.crypto.KeyGenerator
import javax.crypto.spec.GCMParameterSpec

class MainActivity : TauriActivity() {
  private var appWebView: WebView? = null

  private val pickFolderLauncher =
    registerForActivityResult(ActivityResultContracts.OpenDocumentTree()) { treeUri ->
      if (treeUri == null) {
        dispatchWebEvent("noty:android-folder-picked", mapOf("cancelled" to "true"))
        return@registerForActivityResult
      }

      try {
        val flags = Intent.FLAG_GRANT_READ_URI_PERMISSION or Intent.FLAG_GRANT_WRITE_URI_PERMISSION
        contentResolver.takePersistableUriPermission(treeUri, flags)
      } catch (_: Exception) {}

      Thread {
        try {
          val treeDocId = DocumentsContract.getTreeDocumentId(treeUri)
          val rootDocUri = DocumentsContract.buildDocumentUriUsingTree(treeUri, treeDocId)
          val rawName = queryDisplayName(rootDocUri)
            ?: treeDocId.substringAfterLast(':').substringAfterLast('/').ifBlank { "Imported Vault" }
          val safeName = rawName.replace(Regex("[\\\\/:*?\"<>|]"), "-").ifBlank { "Imported Vault" }

          val vaultsRoot = File(filesDir, "vaults")
          if (!vaultsRoot.exists()) vaultsRoot.mkdirs()
          val destDir = File(vaultsRoot, safeName)
          if (!destDir.exists()) destDir.mkdirs()

          val copied = copyTreeToDirectory(treeUri, treeDocId, destDir)
          dispatchWebEvent(
            "noty:android-folder-picked",
            mapOf(
              "path" to destDir.absolutePath,
              "name" to safeName,
              "count" to copied.toString(),
            ),
          )
        } catch (e: Exception) {
          dispatchWebEvent(
            "noty:android-folder-picked",
            mapOf("error" to (e.message ?: "Failed to import folder")),
          )
        }
      }.start()
    }

  inner class NotyAndroidBridge {
    @JavascriptInterface
    fun pickVaultFolder() {
      runOnUiThread {
        pickFolderLauncher.launch(null)
      }
    }

    @JavascriptInterface
    fun saveSyncToken(token: String) {
      try {
        val keyStore = KeyStore.getInstance("AndroidKeyStore").apply { load(null) }
        val alias = "NotySyncToken"
        if (!keyStore.containsAlias(alias)) {
          val generator = KeyGenerator.getInstance(KeyProperties.KEY_ALGORITHM_AES, "AndroidKeyStore")
          generator.init(
            KeyGenParameterSpec.Builder(
              alias,
              KeyProperties.PURPOSE_ENCRYPT or KeyProperties.PURPOSE_DECRYPT,
            ).setBlockModes(KeyProperties.BLOCK_MODE_GCM)
              .setEncryptionPaddings(KeyProperties.ENCRYPTION_PADDING_NONE)
              .build(),
          )
          generator.generateKey()
        }
        val cipher = Cipher.getInstance("AES/GCM/NoPadding")
        val iv = ByteArray(12).also { SecureRandom().nextBytes(it) }
        cipher.init(Cipher.ENCRYPT_MODE, keyStore.getKey(alias, null), GCMParameterSpec(128, iv))
        val ciphertext = cipher.doFinal(token.toByteArray(Charsets.UTF_8))
        getSharedPreferences("noty_secure", MODE_PRIVATE).edit()
          .putString("sync_token_iv", Base64.encodeToString(iv, Base64.NO_WRAP))
          .putString("sync_token_ciphertext", Base64.encodeToString(ciphertext, Base64.NO_WRAP))
          .apply()
      } catch (_: Exception) {}
    }

    @JavascriptInterface
    fun getSyncToken(): String {
      return try {
        val prefs = getSharedPreferences("noty_secure", MODE_PRIVATE)
        val iv = Base64.decode(prefs.getString("sync_token_iv", "") ?: "", Base64.NO_WRAP)
        val ciphertext = Base64.decode(prefs.getString("sync_token_ciphertext", "") ?: "", Base64.NO_WRAP)
        if (iv.isEmpty() || ciphertext.isEmpty()) return ""
        val keyStore = KeyStore.getInstance("AndroidKeyStore").apply { load(null) }
        val cipher = Cipher.getInstance("AES/GCM/NoPadding")
        cipher.init(Cipher.DECRYPT_MODE, keyStore.getKey("NotySyncToken", null), GCMParameterSpec(128, iv))
        String(cipher.doFinal(ciphertext), Charsets.UTF_8)
      } catch (_: Exception) { "" }
    }

    @JavascriptInterface
    fun clearSyncToken() {
      getSharedPreferences("noty_secure", MODE_PRIVATE).edit()
        .remove("sync_token_iv").remove("sync_token_ciphertext").apply()
    }
  }

  override fun onWebViewCreate(webView: WebView) {
    super.onWebViewCreate(webView)
    appWebView = webView
    webView.addJavascriptInterface(NotyAndroidBridge(), "NotyAndroid")
  }

  override fun onCreate(savedInstanceState: Bundle?) {
    enableEdgeToEdge()
    super.onCreate(savedInstanceState)
    val contentView = findViewById<View>(android.R.id.content)
    ViewCompat.setOnApplyWindowInsetsListener(contentView) { view, insets ->
      val bars = insets.getInsets(WindowInsetsCompat.Type.systemBars() or WindowInsetsCompat.Type.ime())
      view.setPadding(bars.left, bars.top, bars.right, bars.bottom)
      insets
    }
    handleIntent(intent)
  }

  override fun onNewIntent(intent: Intent) {
    super.onNewIntent(intent)
    handleIntent(intent)
  }

  private fun queryDisplayName(docUri: Uri): String? {
    return try {
      contentResolver.query(
        docUri,
        arrayOf(DocumentsContract.Document.COLUMN_DISPLAY_NAME),
        null,
        null,
        null,
      )?.use { cursor ->
        if (cursor.moveToFirst()) cursor.getString(0) else null
      }
    } catch (_: Exception) {
      null
    }
  }

  private fun copyTreeToDirectory(treeUri: Uri, parentDocId: String, destDir: File): Int {
    var count = 0
    val childrenUri = DocumentsContract.buildChildDocumentsUriUsingTree(treeUri, parentDocId)
    val projection = arrayOf(
      DocumentsContract.Document.COLUMN_DOCUMENT_ID,
      DocumentsContract.Document.COLUMN_DISPLAY_NAME,
      DocumentsContract.Document.COLUMN_MIME_TYPE,
    )

    contentResolver.query(childrenUri, projection, null, null, null)?.use { cursor ->
      val idCol = cursor.getColumnIndexOrThrow(DocumentsContract.Document.COLUMN_DOCUMENT_ID)
      val nameCol = cursor.getColumnIndexOrThrow(DocumentsContract.Document.COLUMN_DISPLAY_NAME)
      val mimeCol = cursor.getColumnIndexOrThrow(DocumentsContract.Document.COLUMN_MIME_TYPE)

      while (cursor.moveToNext()) {
        val childId = cursor.getString(idCol) ?: continue
        val childName = cursor.getString(nameCol) ?: continue
        val mimeType = cursor.getString(mimeCol) ?: ""

        if (childName == "." || childName == "..") continue

        if (DocumentsContract.Document.MIME_TYPE_DIR == mimeType) {
          val subDir = File(destDir, childName)
          if (!subDir.exists()) subDir.mkdirs()
          count += copyTreeToDirectory(treeUri, childId, subDir)
        } else {
          val childUri = DocumentsContract.buildDocumentUriUsingTree(treeUri, childId)
          val outFile = File(destDir, childName)
          contentResolver.openInputStream(childUri)?.use { input ->
            outFile.outputStream().use { output ->
              input.copyTo(output)
            }
          }
          count++
        }
      }
    }

    return count
  }

  private fun handleIntent(intent: Intent?) {
    if (intent == null) return
    val action = intent.action
    val type = intent.type

    if (Intent.ACTION_SEND == action && type != null) {
      if (type.startsWith("text/")) {
        val sharedText = intent.getStringExtra(Intent.EXTRA_TEXT)
          ?: intent.getStringExtra(Intent.EXTRA_SUBJECT)
        if (sharedText != null) {
          dispatchWebEvent("noty:android-share", mapOf("text" to sharedText))
        }
      }
    } else if ("com.noty.app.ACTION_NEW_NOTE" == action) {
      dispatchWebEvent("noty:android-action", mapOf("action" to "new-note"))
    } else if ("com.noty.app.ACTION_DAILY_NOTE" == action) {
      dispatchWebEvent("noty:android-action", mapOf("action" to "daily-note"))
    }
  }

  private fun dispatchWebEvent(eventName: String, data: Map<String, String>) {
    val jsonPayload = org.json.JSONObject(data).toString()
    val script = "window.dispatchEvent(new CustomEvent('$eventName', { detail: $jsonPayload }));"

    val webView = appWebView ?: return
    webView.post {
      webView.evaluateJavascript(script, null)
    }
  }
}
