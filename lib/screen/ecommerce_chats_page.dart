import 'dart:async';
import 'package:flutter/material.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:flutter_ringtone_player/flutter_ringtone_player.dart';
import '../services/apiservice.dart';
import '../services/order_notification_service.dart';
import '../utils/theme_helper.dart';
import '../main.dart'; // AppColors
import '../widgets/report_bottom_nav_bar.dart';
import 'ecommerce_chat_details_page.dart';

class EcommerceChatsPage extends StatefulWidget {
  const EcommerceChatsPage({Key? key}) : super(key: key);

  @override
  State<EcommerceChatsPage> createState() => _EcommerceChatsPageState();
}

class _EcommerceChatsPageState extends State<EcommerceChatsPage> {
  bool _isLoading = true;
  List<dynamic> _chats = [];
  int? _branchId;
  Timer? _pollingTimer;
  int _totalUnreadCount = 0;

  Color get _bgColor => ThemeHelper.bgColor(context);
  Color get _cardColor => ThemeHelper.cardColor(context);
  Color get _textColor => ThemeHelper.textColor(context);
  Color get _textMuted => ThemeHelper.textMuted(context);

  @override
  void initState() {
    super.initState();
    // Reset global unread badge after the current frame is built
    WidgetsBinding.instance.addPostFrameCallback((_) {
      OrderNotificationService().unreadChatCountNotifier.value = 0;
    });
    
    _loadChats();
    // Start polling every 5 seconds for new chats/updates
    _pollingTimer = Timer.periodic(const Duration(seconds: 5), (_) {
      _loadChats(isPolling: true);
    });
  }

  @override
  void dispose() {
    _pollingTimer?.cancel();
    super.dispose();
  }

  Future<void> _loadChats({bool isPolling = false}) async {
    if (!isPolling && _chats.isEmpty) {
      setState(() => _isLoading = true);
    }
    try {
      final prefs = await SharedPreferences.getInstance();
      _branchId = prefs.getInt('current_branch_id');

      final result = await ApiService.getStaffEcommerceChats(branchId: _branchId);
      if (result.isSuccess && result.data != null) {
        int currentUnread = 0;
        for (var chat in result.data!) {
          currentUnread += (chat['unread_count'] as int? ?? 0);
        }

        if (isPolling && currentUnread > _totalUnreadCount) {
          FlutterRingtonePlayer().playNotification();
        }

        if (mounted) {
          setState(() {
            _chats = result.data!;
            _totalUnreadCount = currentUnread;
          });
        }
      } else {
        if (!isPolling) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text(result.message ?? 'Failed to load chats')),
          );
        }
      }
    } catch (e) {
      debugPrint('Error loading ecommerce chats: $e');
    } finally {
      if (mounted && !isPolling) setState(() => _isLoading = false);
    }
  }

  String _formatDate(String? dateStr) {
    if (dateStr == null) return '';
    try {
      final dt = DateTime.parse(dateStr).toLocal();
      return "${dt.hour.toString().padLeft(2, '0')}:${dt.minute.toString().padLeft(2, '0')}";
    } catch (e) {
      return '';
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: _bgColor,
      appBar: AppBar(
        title: Text('Customer Chats', style: TextStyle(color: _textColor)),
        backgroundColor: _bgColor,
        iconTheme: IconThemeData(color: _textColor),
        elevation: 0,
        actions: [
          IconButton(
            icon: Icon(Icons.refresh, color: AppColors.primaryBlue),
            onPressed: _loadChats,
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: _loadChats,
        color: AppColors.primaryBlue,
        child: _isLoading
            ? const Center(child: CircularProgressIndicator())
            : _chats.isEmpty
                ? ListView(
                    children: [
                      SizedBox(height: MediaQuery.of(context).size.height * 0.3),
                      Center(
                        child: Text(
                          'No customer chats found.',
                          style: TextStyle(color: _textMuted, fontSize: 16),
                        ),
                      ),
                    ],
                  )
                : ListView.separated(
                    itemCount: _chats.length,
                    separatorBuilder: (context, index) => Divider(height: 1, color: ThemeHelper.dividerColor(context)),
                    itemBuilder: (context, index) {
                      final chat = _chats[index];
                      final customer = chat['customer'];
                      final lastMessage = chat['last_message'];
                      final unreadCount = chat['unread_count'] ?? 0;
                      
                      final customerName = customer?['name'] ?? 'Guest Customer';
                      final customerInitial = customerName.isNotEmpty ? customerName[0].toUpperCase() : 'G';
                      
                      String lastMsgText = 'Open chat to view messages';
                      if (lastMessage != null) {
                        if (lastMessage['message'] != null && lastMessage['message'].toString().isNotEmpty) {
                          lastMsgText = lastMessage['message'];
                        } else if (lastMessage['attachment_url'] != null) {
                          lastMsgText = '📷 Photo';
                        }
                      }

                      return ListTile(
                        contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
                        tileColor: _cardColor,
                        leading: CircleAvatar(
                          backgroundColor: AppColors.primaryBlue.withOpacity(0.1),
                          foregroundColor: AppColors.primaryBlue,
                          radius: 24,
                          child: Text(customerInitial, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 18)),
                        ),
                        title: Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Expanded(
                              child: Text(
                                customerName,
                                style: TextStyle(
                                  color: _textColor,
                                  fontWeight: unreadCount > 0 ? FontWeight.bold : FontWeight.w600,
                                ),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                            if (chat['last_message_at'] != null)
                              Text(
                                _formatDate(chat['last_message_at']),
                                style: TextStyle(color: _textMuted, fontSize: 12),
                              ),
                          ],
                        ),
                        subtitle: Padding(
                          padding: const EdgeInsets.only(top: 4.0),
                          child: Row(
                            children: [
                              Expanded(
                                child: Text(
                                  lastMsgText,
                                  style: TextStyle(
                                    color: unreadCount > 0 ? _textColor : _textMuted,
                                    fontWeight: unreadCount > 0 ? FontWeight.bold : FontWeight.normal,
                                    fontSize: 13,
                                  ),
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                ),
                              ),
                              if (unreadCount > 0)
                                Container(
                                  margin: const EdgeInsets.only(left: 8),
                                  padding: const EdgeInsets.all(6),
                                  decoration: const BoxDecoration(
                                    color: AppColors.primaryBlue,
                                    shape: BoxShape.circle,
                                  ),
                                  child: Text(
                                    unreadCount.toString(),
                                    style: const TextStyle(color: Colors.white, fontSize: 10, fontWeight: FontWeight.bold),
                                  ),
                                ),
                            ],
                          ),
                        ),
                        onTap: () async {
                          await Navigator.push(
                            context,
                            MaterialPageRoute(
                              builder: (context) => EcommerceChatDetailsPage(
                                chatId: chat['id'],
                                customerName: customerName,
                                customerPhone: customer?['phone'],
                                customerEmail: customer?['email'],
                              ),
                            ),
                          );
                          _loadChats(); // Refresh when returning
                        },
                      );
                    },
                  ),
      ),
      bottomNavigationBar: const ReportBottomNavBar(
        activeIndex: 4,
        useMainTabs: true,
      ),
    );
  }
}
