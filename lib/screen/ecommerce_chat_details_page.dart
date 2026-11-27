import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter_ringtone_player/flutter_ringtone_player.dart';
import '../services/apiservice.dart';
import '../utils/theme_helper.dart';
import '../main.dart'; // AppColors
import '../services/order_notification_service.dart';

class EcommerceChatDetailsPage extends StatefulWidget {
  final int chatId;
  final String customerName;
  final String? customerPhone;
  final String? customerEmail;

  const EcommerceChatDetailsPage({
    Key? key,
    required this.chatId,
    required this.customerName,
    this.customerPhone,
    this.customerEmail,
  }) : super(key: key);

  @override
  State<EcommerceChatDetailsPage> createState() => _EcommerceChatDetailsPageState();
}

class _EcommerceChatDetailsPageState extends State<EcommerceChatDetailsPage> {
  bool _isLoading = true;
  List<dynamic> _messages = [];
  final TextEditingController _msgController = TextEditingController();
  final ScrollController _scrollController = ScrollController();
  Timer? _pollingTimer;

  Color get _bgColor => ThemeHelper.bgColor(context);
  Color get _cardColor => ThemeHelper.cardColor(context);
  Color get _textColor => ThemeHelper.textColor(context);
  Color get _textMuted => ThemeHelper.textMuted(context);

  @override
  void initState() {
    super.initState();
    // Reset global unread badge when viewing chat
    WidgetsBinding.instance.addPostFrameCallback((_) {
      OrderNotificationService().unreadChatCountNotifier.value = 0;
    });

    _loadMessages();
    // Start polling every 5 seconds for new messages
    _pollingTimer = Timer.periodic(const Duration(seconds: 5), (_) {
      _loadMessages(isPolling: true);
    });
  }

  @override
  void dispose() {
    _pollingTimer?.cancel();
    _msgController.dispose();
    _scrollController.dispose();
    super.dispose();
  }

  Future<void> _loadMessages({bool isPolling = false}) async {
    if (!isPolling) setState(() => _isLoading = true);
    try {
      final result = await ApiService.getStaffEcommerceChatMessages(widget.chatId);
      if (result.isSuccess && result.data != null) {
        if (isPolling && _messages.isNotEmpty && result.data!.length > _messages.length) {
          FlutterRingtonePlayer().playNotification();
        }

        if (mounted) {
          setState(() {
            _messages = result.data!;
          });
          if (!isPolling) {
            _scrollToBottom();
          }
        }
      }
    } catch (e) {
      debugPrint('Error loading chat messages: $e');
    } finally {
      if (mounted && !isPolling) setState(() => _isLoading = false);
    }
  }

  void _scrollToBottom() {
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (_scrollController.hasClients) {
        _scrollController.animateTo(
          _scrollController.position.maxScrollExtent,
          duration: const Duration(milliseconds: 300),
          curve: Curves.easeOut,
        );
      }
    });
  }

  Future<void> _sendMessage() async {
    final text = _msgController.text.trim();
    if (text.isEmpty) return;

    _msgController.clear();
    
    // Optimistic UI update
    final tempMsg = {
      'id': DateTime.now().millisecondsSinceEpoch,
      'sender_type': 'staff',
      'message': text,
      'created_at': DateTime.now().toIso8601String(),
    };
    setState(() {
      _messages.add(tempMsg);
    });
    _scrollToBottom();

    try {
      final result = await ApiService.sendStaffEcommerceMessage(
        widget.chatId,
        message: text,
      );
      if (result.isSuccess) {
        // Reload properly
        _loadMessages(isPolling: true);
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(result.message ?? 'Failed to send message')),
        );
        // Remove optimistic message if failed
        setState(() {
          _messages.removeWhere((m) => m['id'] == tempMsg['id']);
        });
      }
    } catch (e) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Network error. Failed to send message.')),
      );
    }
  }

  String _formatTime(String? dateStr) {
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
        title: Row(
          children: [
            CircleAvatar(
              radius: 16,
              backgroundColor: AppColors.primaryBlue.withOpacity(0.2),
              child: Text(
                widget.customerName.isNotEmpty ? widget.customerName[0].toUpperCase() : 'C',
                style: const TextStyle(color: AppColors.primaryBlue, fontSize: 14, fontWeight: FontWeight.bold),
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisSize: MainAxisSize.min,
                children: [
                  Text(
                    widget.customerName,
                    style: TextStyle(color: _textColor, fontSize: 16),
                    overflow: TextOverflow.ellipsis,
                  ),
                  if (widget.customerPhone != null && widget.customerPhone!.isNotEmpty)
                    Text(
                      widget.customerPhone!,
                      style: TextStyle(color: _textMuted, fontSize: 12),
                    ),
                  if (widget.customerEmail != null && widget.customerEmail!.isNotEmpty && (widget.customerPhone == null || widget.customerPhone!.isEmpty))
                    Text(
                      widget.customerEmail!,
                      style: TextStyle(color: _textMuted, fontSize: 12),
                    ),
                ],
              ),
            ),
          ],
        ),
        backgroundColor: _cardColor,
        iconTheme: IconThemeData(color: _textColor),
        elevation: 1,
      ),
      body: Column(
        children: [
          Expanded(
            child: _isLoading
                ? const Center(child: CircularProgressIndicator())
                : ListView.builder(
                    controller: _scrollController,
                    padding: const EdgeInsets.all(16),
                    itemCount: _messages.length,
                    itemBuilder: (context, index) {
                      final msg = _messages[index];
                      final isStaff = msg['sender_type'] == 'staff';

                      return Align(
                        alignment: isStaff ? Alignment.centerRight : Alignment.centerLeft,
                        child: Container(
                          margin: const EdgeInsets.only(bottom: 12),
                          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                          constraints: BoxConstraints(
                            maxWidth: MediaQuery.of(context).size.width * 0.75,
                          ),
                          decoration: BoxDecoration(
                            color: isStaff ? AppColors.primaryBlue : _cardColor,
                            borderRadius: BorderRadius.only(
                              topLeft: const Radius.circular(16),
                              topRight: const Radius.circular(16),
                              bottomLeft: Radius.circular(isStaff ? 16 : 4),
                              bottomRight: Radius.circular(isStaff ? 4 : 16),
                            ),
                            border: isStaff ? null : Border.all(color: ThemeHelper.dividerColor(context)),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              if (msg['attachment_url'] != null)
                                Padding(
                                  padding: const EdgeInsets.only(bottom: 8.0),
                                  child: ClipRRect(
                                    borderRadius: BorderRadius.circular(8),
                                    child: Image.network(
                                      msg['attachment_url'].toString().startsWith('http')
                                          ? msg['attachment_url']
                                          : '${ApiService.baseUrl.replaceAll('/api', '')}/storage/${msg['attachment_url'].toString().replaceAll('storage/', '')}',
                                      height: 150,
                                      width: double.infinity,
                                      fit: BoxFit.cover,
                                      errorBuilder: (c, o, s) => const Icon(Icons.broken_image),
                                    ),
                                  ),
                                ),
                              if (msg['message'] != null && msg['message'].toString().isNotEmpty)
                                Text(
                                  msg['message'],
                                  style: TextStyle(
                                    color: isStaff ? Colors.white : _textColor,
                                    fontSize: 15,
                                  ),
                                ),
                              const SizedBox(height: 4),
                              Row(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Text(
                                    _formatTime(msg['created_at']),
                                    style: TextStyle(
                                      color: isStaff ? Colors.white70 : _textMuted,
                                      fontSize: 10,
                                    ),
                                  ),
                                  if (isStaff) ...[
                                    const SizedBox(width: 4),
                                    Icon(
                                      Icons.done_all,
                                      size: 12,
                                      color: msg['is_read_by_customer'] == true ? Colors.blue[200] : Colors.white70,
                                    ),
                                  ]
                                ],
                              ),
                            ],
                          ),
                        ),
                      );
                    },
                  ),
          ),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
            decoration: BoxDecoration(
              color: _cardColor,
              boxShadow: [
                BoxShadow(
                  color: Colors.black.withOpacity(0.05),
                  blurRadius: 5,
                  offset: const Offset(0, -2),
                )
              ],
            ),
            child: SafeArea(
              child: Row(
                children: [
                  Expanded(
                    child: Container(
                      decoration: BoxDecoration(
                        color: _bgColor,
                        borderRadius: BorderRadius.circular(24),
                        border: Border.all(color: ThemeHelper.dividerColor(context)),
                      ),
                      child: Row(
                        children: [
                          Expanded(
                            child: TextField(
                              controller: _msgController,
                              style: TextStyle(color: _textColor),
                              decoration: InputDecoration(
                                hintText: 'Type a message...',
                                hintStyle: TextStyle(color: _textMuted),
                                border: InputBorder.none,
                                contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                              ),
                              textCapitalization: TextCapitalization.sentences,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(width: 8),
                  GestureDetector(
                    onTap: _sendMessage,
                    child: CircleAvatar(
                      backgroundColor: AppColors.primaryBlue,
                      radius: 22,
                      child: const Icon(Icons.send, color: Colors.white, size: 20),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}
