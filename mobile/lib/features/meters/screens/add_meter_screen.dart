import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/api/api_exception.dart';
import '../../../core/di/app_scope.dart';
import '../../../core/theme/app_colors.dart';
import '../data/meter_repository.dart';
import '../../../shared/widgets/app_back_button.dart';

const usageTypes = ['domicile', 'boutique', 'restaurant', 'atelier', 'autre'];

class AddMeterScreen extends StatefulWidget {
  const AddMeterScreen({super.key});

  @override
  State<AddMeterScreen> createState() => _AddMeterScreenState();
}

class _AddMeterScreenState extends State<AddMeterScreen> {
  final _formKey = GlobalKey<FormState>();
  final _numberController = TextEditingController();
  final _labelController = TextEditingController();
  String _usageType = usageTypes.first;

  bool _loading = false;
  String? _error;

  @override
  void dispose() {
    _numberController.dispose();
    _labelController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;

    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      await MeterRepository(AppScope.of(context).api).create(
        meterNumber: _numberController.text,
        label: _labelController.text,
        usageType: _usageType,
      );
      if (!mounted) return;
      context.go('/home');
    } on ApiException catch (exception) {
      if (!mounted) return;
      setState(() => _error = exception.errorFor('meter_number'));
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        leading: const AppBackButton(),
        title: const Text('Associer un compteur'),
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(24),
          child: Form(
            key: _formKey,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const Icon(Icons.electrical_services, size: 56, color: AppColors.electric),
                const SizedBox(height: 12),
                if (_error != null)
                  Container(
                    margin: const EdgeInsets.only(bottom: 16),
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: AppColors.critical.withValues(alpha: 0.1),
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Text(_error!, style: const TextStyle(color: AppColors.critical)),
                  ),
                TextFormField(
                  controller: _numberController,
                  keyboardType: TextInputType.number,
                  decoration: const InputDecoration(
                    labelText: 'Numéro du compteur',
                    hintText: '0123 4567 8901',
                    prefixIcon: Icon(Icons.numbers),
                  ),
                  validator: (value) {
                    final digits = value?.replaceAll(RegExp(r'\D'), '') ?? '';
                    if (digits.length < 6) return 'Numéro invalide.';
                    return null;
                  },
                ),
                const SizedBox(height: 16),
                TextFormField(
                  controller: _labelController,
                  decoration: const InputDecoration(
                    labelText: 'Nom du compteur',
                    hintText: 'Maison',
                    prefixIcon: Icon(Icons.home_outlined),
                  ),
                  validator: (value) => (value == null || value.trim().isEmpty)
                      ? 'Donnez un nom au compteur.'
                      : null,
                ),
                const SizedBox(height: 16),
                DropdownButtonFormField<String>(
                  initialValue: _usageType,
                  decoration: const InputDecoration(
                    labelText: 'Type d’usage',
                    prefixIcon: Icon(Icons.category_outlined),
                  ),
                  items: [
                    for (final type in usageTypes)
                      DropdownMenuItem(
                        value: type,
                        child: Text(type[0].toUpperCase() + type.substring(1)),
                      ),
                  ],
                  onChanged: (value) => setState(() => _usageType = value ?? usageTypes.first),
                ),
                const SizedBox(height: 24),
                FilledButton(
                  onPressed: _loading ? null : _submit,
                  child: _loading
                      ? const SizedBox(
                          height: 20,
                          width: 20,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        )
                      : const Text('Associer et synchroniser'),
                ),
                const SizedBox(height: 16),
                const Text(
                  'MODE DÉMO : DONNÉES SIMULÉES',
                  textAlign: TextAlign.center,
                  style: TextStyle(fontSize: 11, color: AppColors.muted),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
