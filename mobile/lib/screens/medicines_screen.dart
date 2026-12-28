import 'package:flutter/material.dart';

import '../api/api_client.dart';
import '../models/models.dart';

class MedicinesScreen extends StatefulWidget {
  const MedicinesScreen({super.key});

  @override
  State<MedicinesScreen> createState() => _MedicinesScreenState();
}

class _MedicinesScreenState extends State<MedicinesScreen> {
  final _search = TextEditingController();
  List<Medicine> _meds = [];
  bool _loading = false;
  bool _lowOnly = false;
  String? _error;

  Future<void> _load([String? q]) async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await ApiClient.instance.get('/pharmacy/medicines', {
        if ((q ?? _search.text).trim().isNotEmpty) 'q': (q ?? _search.text).trim(),
        if (_lowOnly) 'low_stock': '1',
        'per_page': '100',
      });
      setState(() {
        _meds = (res['data'] as List? ?? [])
            .whereType<Map>()
            .map((m) => Medicine.fromJson(Map<String, dynamic>.from(m)))
            .toList();
      });
    } on ApiException catch (e) {
      setState(() => _error = e.message);
    } catch (_) {
      setState(() => _error = 'Failed to load medicines.');
    } finally {
      setState(() => _loading = false);
    }
  }

  @override
  void initState() {
    super.initState();
    _load('');
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Pharmacy Stock')),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.all(12),
            child: Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: _search,
                    decoration: InputDecoration(
                      hintText: 'Medicine name…',
                      prefixIcon: const Icon(Icons.search),
                      border: const OutlineInputBorder(),
                      isDense: true,
                    ),
                    onSubmitted: (_) => _load(),
                  ),
                ),
                const SizedBox(width: 8),
                FilterChip(
                  label: const Text('Low stock'),
                  selected: _lowOnly,
                  onSelected: (v) {
                    setState(() => _lowOnly = v);
                    _load();
                  },
                ),
              ],
            ),
          ),
          Expanded(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : _error != null
                    ? Center(child: Text(_error!))
                    : ListView.separated(
                        padding: const EdgeInsets.symmetric(horizontal: 12),
                        itemCount: _meds.length,
                        separatorBuilder: (_, __) => const Divider(height: 1),
                        itemBuilder: (_, i) {
                          final m = _meds[i];
                          return ListTile(
                            title: Text(m.name),
                            subtitle: Text('${m.unit ?? ''} · ৳${m.price ?? '-'}'),
                            trailing: Chip(
                              label: Text('Stock: ${m.stockQty ?? '?'}'),
                              backgroundColor: m.lowStock
                                  ? Colors.red.withValues(alpha: .15)
                                  : Colors.green.withValues(alpha: .15),
                              labelStyle: TextStyle(
                                  color: m.lowStock ? Colors.red : Colors.green,
                                  fontWeight: FontWeight.w600),
                            ),
                          );
                        },
                      ),
          ),
        ],
      ),
    );
  }
}
