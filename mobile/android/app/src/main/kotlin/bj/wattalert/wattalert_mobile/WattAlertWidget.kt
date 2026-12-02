package bj.wattalert.wattalert_mobile

import android.appwidget.AppWidgetManager
import android.appwidget.AppWidgetProvider
import android.content.ComponentName
import android.content.Context
import android.graphics.Color
import android.widget.RemoteViews

class WattAlertWidget : AppWidgetProvider() {
    override fun onUpdate(
        context: Context,
        appWidgetManager: AppWidgetManager,
        appWidgetIds: IntArray
    ) {
        val prefs = context.getSharedPreferences("wattalert_widget", Context.MODE_PRIVATE)

        for (id in appWidgetIds) {
            val views = RemoteViews(context.packageName, R.layout.widget_layout)
            views.setTextViewText(R.id.widget_label, prefs.getString("label", "WattAlert"))

            val percent = prefs.getFloat("percent", 0f)
            views.setTextViewText(R.id.widget_percent, String.format("%.0f %%", percent))
            views.setTextColor(
                R.id.widget_percent,
                colorForLevel(prefs.getString("level", "comfortable"))
            )

            views.setTextViewText(
                R.id.widget_credit,
                String.format("%.1f kWh restants", prefs.getFloat("credit", 0f))
            )

            val days = prefs.getFloat("daysLeft", -1f)
            views.setTextViewText(
                R.id.widget_days,
                if (days < 0) "Autonomie : --" else "Autonomie : ${days.toInt()} j"
            )

            appWidgetManager.updateAppWidget(id, views)
        }
    }

    private fun colorForLevel(level: String?): Int = when (level) {
        "info" -> Color.parseColor("#2F80ED")
        "warning" -> Color.parseColor("#F5A623")
        "urgent" -> Color.parseColor("#E8590C")
        "critical" -> Color.parseColor("#C92A2A")
        else -> Color.parseColor("#12B76A")
    }

    companion object {
        fun refresh(context: Context) {
            val manager = AppWidgetManager.getInstance(context)
            val component = ComponentName(context, WattAlertWidget::class.java)
            WattAlertWidget().onUpdate(context, manager, manager.getAppWidgetIds(component))
        }
    }
}
