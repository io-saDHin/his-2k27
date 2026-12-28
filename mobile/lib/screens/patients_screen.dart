import 'package:flutter/material.dart';

import '../api/api_client.dart';
import '../models/models.dart';

class PatientsScreen extends StatefulWidget {
  const PatientsScreen({super.key});

  @override
  State<PatientsScreen> createState() => _PatientsScreenState();
}

class _PatientsScreenState extends State<PatientsScreen> {
  final _search = TextEditingController();
  List<Patient> _patients = [];
  bool _loading = false;
  String? _error;

  Future<void> _searchPatients([String? q]) async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await ApiClient.instance.get('/patients', {
        if ((q ?? _search.text).trim().isNotEmpty) 'q': (q ?? _search.text).trim(),
        'per_page': '50',
      });
      setState(() {
        _patients = (res['data'] as List? ?? [])
            .whereType<Map>()
            .map((p) => Patient.fromJson(Map<String, dynamic>.from(p)))
            .toList();
      });
    } on ApiException catch (e) {
      setState(() => _error = e.message);
    } catch (_) {
      setState(() => _error = 'Search failed.');
    } finally {
      setState(() => _loading = false);
    }
  }

  @override
  void initState() {
    super.initState();
    _searchPatients('');
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Patients')),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.all(12),
            child: TextField(
              controller: _search,
              decoration: InputDecoration(
                hintText: 'Name, patient no or phone…',
                prefixIcon: const Icon(Icons.search),
                border: const OutlineInputBorder(),
                suffixIcon: IconButton(icon: const Icon(Icons.clear), onPressed: () {
                  _search.clear();
                  _searchPatients('');
                }),
              ),
              onSubmitted: (_) => _searchPatients(),
            ),
          ),
          Expanded(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : _error != null
                    ? Center(child: Text(_error!))
                    : ListView.separated(
                        padding: const EdgeInsets.symmetric(horizontal: 12),
                        itemCount: _patients.length,
                        separatorBuilder: (_, __) => const Divider(height: 1),
                        itemBuilder: (_, i) {
                          final p = _patients[i];
                          return ListTile(
                            leading: CircleAvatar(child: Text(p.fullName.isEmpty ? '?' : p.fullName[0])),
                            title: Text(p.fullName),
                            subtitle: Text('${p.patientNo} · ${p.gender ?? ''} · ${p.dob ?? ''}'),
                            trailing: p.phone != null ? Text(p.phone!) : null,
                          );
                        },
                      ),
          ),
        ],
      ),
    );
  }
}
