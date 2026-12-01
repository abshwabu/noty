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
