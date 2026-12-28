import 'package:flutter/material.dart';

import '../api/api_client.dart';
import '../models/models.dart';

class LabOrdersScreen extends StatefulWidget {
  const LabOrdersScreen({super.key});

  @override
  State<LabOrdersScreen> createState() => _LabOrdersScreenState();
}

class _LabOrdersScreenState extends State<LabOrdersScreen> {
  List<LabOrder> _orders = [];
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
      final res = await ApiClient.instance.get('/lab/orders', {'per_page': '50'});
      setState(() {
        _orders = (res['data'] as List? ?? [])
            .whereType<Map>()
            .map((o) => LabOrder.fromJson(Map<String, dynamic>.from(o)))
            .toList();
      });
    } on ApiException catch (e) {
      setState(() => _error = e.message);
    } catch (_) {
      setState(() => _error = 'Failed to load lab orders.');
    } finally {
      setState(() => _loading = false);
    }
  }

  Color _statusColor(String s) => switch (s) {
        'reported' || 'completed' || 'delivered' => Colors.green,
        'cancelled' => Colors.red,
        _ => Colors.orange,
      };

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Laboratory'),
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
                    itemCount: _orders.length,
                    separatorBuilder: (_, __) => const SizedBox(height: 8),
                    itemBuilder: (_, i) {
                      final o = _orders[i];
                      return Card(
                        child: ExpansionTile(
                          leading: CircleAvatar(child: Text('${i + 1}')),
                          title: Text(o.patientName ?? o.orderNo),
                          subtitle: Text('${o.orderNo} · ${o.tests.join(', ')}'),
                          trailing: Chip(
                            label: Text(o.status, style: const TextStyle(fontSize: 11)),
                            backgroundColor: _statusColor(o.status).withValues(alpha: .15),
                          ),
                          children: [
                            if (o.results.isEmpty)
                              const Padding(
                                padding: EdgeInsets.all(12),
                                child: Text('No results yet.', style: TextStyle(color: Colors.grey)),
                              )
                            else
                              ...o.results.map((r) => ListTile(
                                    dense: true,
                                    title: Text('${r['parameter'] ?? ''}'),
                                    subtitle: Text('${r['result_value'] ?? '…'} ${r['unit'] ?? ''} · ref ${r['normal_range'] ?? '—'}'),
                                    trailing: r['flag'] == 'normal'
                                        ? null
                                        : Text('${r['flag']}',
                                            style: const TextStyle(color: Colors.red, fontWeight: FontWeight.bold)),
                                  )),
                          ],
                        ),
                      );
                    },
                  ),
                ),
    );
  }
}
