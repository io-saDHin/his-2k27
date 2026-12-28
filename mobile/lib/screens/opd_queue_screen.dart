import 'package:flutter/material.dart';

import '../api/api_client.dart';
import '../models/models.dart';

/// Live OPD token board — call next / mark done.
class OpdQueueScreen extends StatefulWidget {
  const OpdQueueScreen({super.key});

  @override
  State<OpdQueueScreen> createState() => _OpdQueueScreenState();
}

class _OpdQueueScreenState extends State<OpdQueueScreen> {
  List<OpdToken> _tokens = [];
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await ApiClient.instance.get('/queue', {
        'date': DateTime.now().toIso8601String().substring(0, 10),
        'per_page': '100',
      });
      final rows = (res['data'] as List? ?? [])
          .whereType<Map>()
          .map((t) => OpdToken.fromJson(Map<String, dynamic>.from(t)))
          .toList();
      setState(() => _tokens = rows);
    } on ApiException catch (e) {
      setState(() => _error = e.message);
    } catch (_) {
      setState(() => _error = 'Failed to load queue.');
    } finally {
      setState(() => _loading = false);
    }
  }

  Future<void> _setStatus(OpdToken t, String status) async {
    try {
      await ApiClient.instance.patch('/queue/${t.id}/status', {'status': status});
      _load();
    } on ApiException catch (e) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message)));
    }
  }

  Color _statusColor(String s) => switch (s) {
        'done' => Colors.green,
        'with_doctor' || 'in_consultation' => Colors.blue,
        'called' => Colors.orange,
        'cancelled' || 'no_show' => Colors.red,
        _ => Colors.grey,
      };

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('OPD Queue'),
        actions: [IconButton(icon: const Icon(Icons.refresh), onPressed: _load)],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
              ? Center(child: Text(_error!))
              : RefreshIndicator(
                  onRefresh: _load,
                  child: ListView.separated(
                    padding: const EdgeInsets.all(12),
                    itemCount: _tokens.length,
                    separatorBuilder: (_, __) => const SizedBox(height: 8),
                    itemBuilder: (_, i) {
                      final t = _tokens[i];
                      return Card(
                        child: ListTile(
                          leading: CircleAvatar(
                            backgroundColor: _statusColor(t.status).withValues(alpha: .15),
                            child: Text('#${i + 1}',
                                style: TextStyle(color: _statusColor(t.status))),
                          ),
                          title: Text(t.patient?.fullName ?? '—',
                              style: const TextStyle(fontWeight: FontWeight.w600)),
                          subtitle: Text('${t.tokenNo} · ${t.doctorName ?? '—'}'
                              '${t.emergency ? ' · 🚑 EMERGENCY' : ''}'),
                          trailing: Wrap(spacing: 4, children: [
                            Chip(
                              label: Text(t.status.replaceAll('_', ' '),
                                  style: const TextStyle(fontSize: 11)),
                              backgroundColor: _statusColor(t.status).withValues(alpha: .15),
                            ),
                            if (t.status == 'waiting')
                              IconButton(
                                icon: const Icon(Icons.notifications_active, color: Colors.orange),
                                tooltip: 'Call',
                                onPressed: () => _setStatus(t, 'called'),
                              ),
                            if (t.status == 'called')
                              IconButton(
                                icon: const Icon(Icons.meeting_room, color: Colors.blue),
                                tooltip: 'To doctor',
                                onPressed: () => _setStatus(t, 'with_doctor'),
                              ),
                            if (t.status != 'done' && t.status != 'cancelled')
                              IconButton(
                                icon: const Icon(Icons.check_circle, color: Colors.green),
                                tooltip: 'Done',
                                onPressed: () => _setStatus(t, 'done'),
                              ),
                          ]),
                        ),
                      );
                    },
                  ),
                ),
    );
  }
}
