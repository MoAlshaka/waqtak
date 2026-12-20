import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';

import 'api.dart';

/// Server-sent reminders over Firebase Cloud Messaging.
///
/// Firebase needs a google-services.json from *your own* Firebase project. When
/// that file is missing the app still builds and runs: initialisation fails
/// quietly and local notifications carry the reminders on their own.
class PushService {
  PushService(this.api);

  final ApiClient api;
  bool available = false;
  String? token;

  Future<void> init() async {
    try {
      await Firebase.initializeApp();
      available = true;
    } catch (error) {
      debugPrint('Firebase not configured, falling back to local notifications: $error');
      return;
    }

    try {
      final messaging = FirebaseMessaging.instance;
      await messaging.requestPermission(alert: true, badge: true, sound: true);

      token = await messaging.getToken();
      if (token != null && api.token != null) {
        await api.registerDevice(token!);
      }

      messaging.onTokenRefresh.listen((fresh) async {
        token = fresh;
        if (api.token != null) {
          try {
            await api.registerDevice(fresh);
          } catch (_) {
            // Try again on the next launch.
          }
        }
      });
    } catch (error) {
      debugPrint('FCM token registration failed: $error');
    }
  }

  Future<void> registerWithServer() async {
    if (!available || token == null) return;
    try {
      await api.registerDevice(token!);
    } catch (_) {
      // Not fatal: the token is retried on the next launch.
    }
  }
}
