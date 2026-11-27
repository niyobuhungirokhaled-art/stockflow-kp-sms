import 'dart:async';
import 'dart:io';
import 'dart:ui';
import 'dart:convert';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter_background_service/flutter_background_service.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:pusher_client_socket/pusher_client_socket.dart';
import '../main.dart';
import '../screen/ecommerce_chats_page.dart';
import '../services/order_notification_service.dart';

Future<void> initializeBackgroundService() async {
  const AndroidNotificationChannel channel = AndroidNotificationChannel(
    'ecommerce_chat_background_channel',
    'Stockflow Background Service',
    description: 'This channel is used for real-time notifications',
    importance: Importance.high,
  );

  final FlutterLocalNotificationsPlugin flutterLocalNotificationsPlugin =
      FlutterLocalNotificationsPlugin();

  const AndroidInitializationSettings initializationSettingsAndroid =
      AndroidInitializationSettings('@mipmap/ic_launcher');
  const DarwinInitializationSettings initializationSettingsDarwin =
      DarwinInitializationSettings();
  const LinuxInitializationSettings initializationSettingsLinux =
      LinuxInitializationSettings(defaultActionName: 'Open notification');

  const InitializationSettings initializationSettings = InitializationSettings(
    android: initializationSettingsAndroid,
    iOS: initializationSettingsDarwin,
    macOS: initializationSettingsDarwin,
    linux: initializationSettingsLinux,
  );

  await flutterLocalNotificationsPlugin.initialize(
    initializationSettings,
    onDidReceiveNotificationResponse: (NotificationResponse response) {
      if (response.payload != null) {
        // Use navigator key to open chat page
        if (NavigationService.navigatorKey.currentState != null) {
          NavigationService.navigatorKey.currentState!.push(
            MaterialPageRoute(builder: (context) => const EcommerceChatsPage()),
          );
        } else {
          pendingNotificationPayload = response.payload;
        }
      }
    },
  );

  final androidImplementation =
      flutterLocalNotificationsPlugin
          .resolvePlatformSpecificImplementation<
            AndroidFlutterLocalNotificationsPlugin
          >();

  if (androidImplementation != null) {
    await androidImplementation.createNotificationChannel(channel);
    await androidImplementation.requestNotificationsPermission();
  }

  if (!kIsWeb && (Platform.isAndroid || Platform.isIOS)) {
    try {
      final service = FlutterBackgroundService();
      await service.configure(
        androidConfiguration: AndroidConfiguration(
          onStart: onStart,
          autoStart: true,
          isForegroundMode: true,
          notificationChannelId: 'ecommerce_chat_background_channel',
          initialNotificationTitle: 'Stockflow Service',
          initialNotificationContent: 'Listening for new messages...',
          foregroundServiceNotificationId: 888,
        ),
        iosConfiguration: IosConfiguration(
          autoStart: true,
          onForeground: onStart,
          onBackground: onIosBackground,
        ),
      );

      await service.startService();

      service.on('update').listen((event) {
        if (event != null && event['action'] == 'new_chat_message') {
          OrderNotificationService().unreadChatCountNotifier.value++;
        }
      });
    } catch (e) {
      print("Failed to configure background service: $e");
    }
  }
}

@pragma('vm:entry-point')
Future<bool> onIosBackground(ServiceInstance service) async {
  return true;
}

@pragma('vm:entry-point')
void onStart(ServiceInstance service) async {
  DartPluginRegistrant.ensureInitialized();

  final FlutterLocalNotificationsPlugin flutterLocalNotificationsPlugin =
      FlutterLocalNotificationsPlugin();

  const AndroidInitializationSettings initializationSettingsAndroid =
      AndroidInitializationSettings('@mipmap/ic_launcher');
  const DarwinInitializationSettings initializationSettingsDarwin =
      DarwinInitializationSettings();
  const LinuxInitializationSettings initializationSettingsLinux =
      LinuxInitializationSettings(defaultActionName: 'Open notification');

  const InitializationSettings initializationSettings = InitializationSettings(
    android: initializationSettingsAndroid,
    iOS: initializationSettingsDarwin,
    macOS: initializationSettingsDarwin,
    linux: initializationSettingsLinux,
  );
  await flutterLocalNotificationsPlugin.initialize(initializationSettings);

  final prefs = await SharedPreferences.getInstance();
  final branchId = prefs.getInt('current_branch_id');

  if (branchId == null) {
    return; // Cannot listen without branch_id
  }

  try {
    PusherOptions options = PusherOptions(
      key: "038d73c31ef4f2027dbb41f90d272054",
      host: 'stockflow.world',
      wsPort: 443,
      encrypted: true,
      cluster: 'mt1',
      authOptions: const PusherAuthOptions(
        'https://stockflow.world/api/broadcasting/auth',
      ),
    );

    PusherClient pusher = PusherClient(options: options);

    String? lastConnectionState;
    pusher.onConnectionStateChange((state) {
      if (!kDebugMode) return;
      // This client emits Connected/Disconnected objects, not currentState fields.
      final currentState = state.runtimeType.toString();
      if (currentState != lastConnectionState) {
        debugPrint('Pusher connection state: $currentState');
        lastConnectionState = currentState;
      }
      if (state is Disconnected && state.error != null) {
        debugPrint('Pusher connection error: ${state.error}');
      }
    });

    final channelName = 'branch.$branchId.chats';
    Channel channel = pusher.subscribe(channelName);

    channel.bind('message.sent', (dynamic event) {
      if (event != null) {
        try {
          String? dataStr;
          if (event is Map) {
            dataStr = jsonEncode(event);
          } else if (event is String) {
            dataStr = event;
          } else {
            try {
              dataStr = (event as dynamic).data?.toString();
            } catch (_) {}
          }
          
          if (dataStr != null) {
            final data = jsonDecode(dataStr);
            final messageData = data['message'] ?? data;
            if (messageData != null && messageData['sender_type'] == 'staff') {
              return; // Ignore messages sent by staff
            }
            
            // Notify main UI isolate
            service.invoke('update', {'action': 'new_chat_message'});
          }
        } catch (e) {
          print("Error parsing event data: $e");
        }
      }

      // Trigger local notification
      flutterLocalNotificationsPlugin.show(
        event.hashCode,
        'New Message',
        'You have received a new chat message from a customer',
        const NotificationDetails(
          android: AndroidNotificationDetails(
            'ecommerce_chat_background_channel',
            'Stockflow Background Service',
            icon: '@mipmap/ic_launcher',
            importance: Importance.max,
            priority: Priority.high,
            playSound: true,
          ),
        ),
        payload: 'chat',
      );
    });

    channel.bind('\\App\\Events\\EcommerceChatMessageSent', (dynamic event) {
      if (event != null) {
        try {
          String? dataStr;
          if (event is Map) {
            dataStr = jsonEncode(event);
          } else if (event is String) {
            dataStr = event;
          } else {
            try {
              dataStr = (event as dynamic).data?.toString();
            } catch (_) {}
          }

          if (dataStr != null) {
            final data = jsonDecode(dataStr);
            final messageData = data['message'] ?? data;
            if (messageData != null && messageData['sender_type'] == 'staff') {
              return; // Ignore messages sent by staff
            }
          }
        } catch (e) {
          print("Error parsing event data: $e");
        }
      }

      // Trigger local notification
      flutterLocalNotificationsPlugin.show(
        event.hashCode,
        'New Message',
        'You have received a new chat message from a customer',
        const NotificationDetails(
          android: AndroidNotificationDetails(
            'ecommerce_chat_background_channel',
            'Stockflow Background Service',
            icon: '@mipmap/ic_launcher',
            importance: Importance.max,
            priority: Priority.high,
            playSound: true,
          ),
        ),
        payload: 'chat',
      );
    });
  } catch (e) {
    print("Background service error: $e");
  }

  service.on('stopService').listen((event) {
    service.stopSelf();
  });
}
