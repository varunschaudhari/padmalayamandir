import 'package:flutter/foundation.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:timezone/data/latest_all.dart' as tzdata;
import 'package:timezone/timezone.dart' as tz;

import 'models.dart';

/// Texts for one reminder, written by the caller in the app's language.
typedef ReminderText = ({String title, String body});

/// Sankashti and festival reminders, scheduled on the phone itself from the
/// festival calendar (no server or push service needed).
class Reminders {
  static final FlutterLocalNotificationsPlugin _plugin = FlutterLocalNotificationsPlugin();
  static bool _ready = false;

  static Future<void> init() async {
    try {
      tzdata.initializeTimeZones();
      await _plugin.initialize(
        const InitializationSettings(android: AndroidInitializationSettings('@mipmap/ic_launcher')),
      );
      _ready = true;
    } on Exception catch (e) {
      debugPrint('Reminders unavailable: $e');
    }
  }

  /// Android 13+ asks the devotee once. Returns false if they said no.
  static Future<bool> requestPermission() async {
    final android = _plugin.resolvePlatformSpecificImplementation<AndroidFlutterLocalNotificationsPlugin>();
    return await android?.requestNotificationsPermission() ?? true;
  }

  static Future<void> cancelAll() async {
    if (_ready) await _plugin.cancelAll();
  }

  /// Replaces all reminders: the morning of each Sankashti and festival, and
  /// half an hour before moonrise on Sankashti. Returns how many were set.
  static Future<int> schedule(
    List<Festival> festivals, {
    required ReminderText Function(Festival f) morning,
    required ReminderText Function(Festival f) moonrise,
    required String channelName,
  }) async {
    if (!_ready) return 0;
    await _plugin.cancelAll();

    final ist = tz.getLocation('Asia/Kolkata');
    final now = tz.TZDateTime.now(ist);
    final details = NotificationDetails(
      android: AndroidNotificationDetails(
        'padmalaya_festivals',
        channelName,
        importance: Importance.high,
        priority: Priority.high,
      ),
    );

    var count = 0;
    for (final f in festivals.take(24)) {
      final day = f.day;
      final at = tz.TZDateTime(ist, day.year, day.month, day.day, 6, 30);
      if (at.isAfter(now)) {
        final text = morning(f);
        await _plugin.zonedSchedule(f.id * 10 + 1, text.title, text.body, at, details,
            androidScheduleMode: AndroidScheduleMode.inexactAllowWhileIdle);
        count++;
      }
      if (f.isSankashti && f.moonrise.contains(':')) {
        final mins = minutesOf(f.moonrise);
        final moon = tz.TZDateTime(ist, day.year, day.month, day.day, mins ~/ 60, mins % 60).subtract(const Duration(minutes: 30));
        if (moon.isAfter(now)) {
          final text = moonrise(f);
          await _plugin.zonedSchedule(f.id * 10 + 2, text.title, text.body, moon, details,
              androidScheduleMode: AndroidScheduleMode.inexactAllowWhileIdle);
          count++;
        }
      }
    }
    return count;
  }
}
