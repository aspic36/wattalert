package bj.wattalert.wattalert_mobile

import android.content.Intent
import android.net.Uri
import androidx.core.content.FileProvider
import io.flutter.embedding.android.FlutterActivity
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.plugin.common.MethodCall
import io.flutter.plugin.common.MethodChannel
import java.io.File

class MainActivity : FlutterActivity() {
    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)

        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, "wattalert/updater")
            .setMethodCallHandler { call: MethodCall, result: MethodChannel.Result ->
                when (call.method) {
                    "openUrl" -> {
                        val url = call.argument<String>("url")
                        if (url == null) {
                            result.error("NO_URL", "URL manquante", null)
                            return@setMethodCallHandler
                        }
                        val intent = Intent(Intent.ACTION_VIEW, Uri.parse(url))
                        intent.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
                        startActivity(intent)
                        result.success(null)
                    }
                    "installApk" -> {
                        val path = call.argument<String>("path")
                        if (path == null) {
                            result.error("NO_PATH", "APK manquant", null)
                            return@setMethodCallHandler
                        }
                        val source = File(path)
                        val target = File(cacheDir, "wattalert-update.apk")
                        source.copyTo(target, overwrite = true)
                        val uri = FileProvider.getUriForFile(
                            this,
                            "$packageName.fileprovider",
                            target
                        )
                        val intent = Intent(Intent.ACTION_VIEW).apply {
                            setDataAndType(uri, "application/vnd.android.package-archive")
                            addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION)
                            addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
                        }
                        startActivity(intent)
                        result.success(null)
                    }
                    else -> result.notImplemented()
                }
            }

        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, "wattalert/widget")
            .setMethodCallHandler { call: MethodCall, result: MethodChannel.Result ->
                when (call.method) {
                    "updateWidget" -> {
                        val prefs = getSharedPreferences("wattalert_widget", MODE_PRIVATE)
                        prefs.edit().apply {
                            putString("label", call.argument<String>("label") ?: "WattAlert")
                            putFloat("credit", (call.argument<Double>("credit") ?: 0.0).toFloat())
                            putFloat("percent", (call.argument<Double>("percent") ?: 0.0).toFloat())
                            putFloat("daysLeft", (call.argument<Double>("daysLeft") ?: -1.0).toFloat())
                            putString("level", call.argument<String>("level") ?: "comfortable")
                            apply()
                        }
                        WattAlertWidget.refresh(this)
                        result.success(null)
                    }
                    "clearWidget" -> {
                        getSharedPreferences("wattalert_widget", MODE_PRIVATE)
                            .edit().clear().apply()
                        WattAlertWidget.refresh(this)
                        result.success(null)
                    }
                    else -> result.notImplemented()
                }
            }

        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, "wattalert/sharing")
            .setMethodCallHandler { call: MethodCall, result: MethodChannel.Result ->
                when (call.method) {
                    "shareFile" -> {
                        val path = call.argument<String>("path")
                        val mime = call.argument<String>("mime") ?: "text/plain"
                        if (path == null) {
                            result.error("NO_PATH", "Fichier manquant", null)
                            return@setMethodCallHandler
                        }
                        val uri = FileProvider.getUriForFile(
                            this,
                            "$packageName.fileprovider",
                            File(path)
                        )
                        val intent = Intent(Intent.ACTION_SEND).apply {
                            type = mime
                            putExtra(Intent.EXTRA_STREAM, uri)
                            addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION)
                        }
                        startActivity(Intent.createChooser(intent, "Partager l’historique"))
                        result.success(null)
                    }
                    else -> result.notImplemented()
                }
            }
    }
}
