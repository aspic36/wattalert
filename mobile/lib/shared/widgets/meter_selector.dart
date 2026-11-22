import 'package:material_ui/material_ui.dart';

import '../../features/meters/models/meter_model.dart';

class MeterSelector extends StatelessWidget {
  const MeterSelector({
    required this.meters,
    required this.selectedId,
    required this.onChanged,
    super.key,
  });

  final List<MeterModel> meters;
  final int selectedId;
  final ValueChanged<int> onChanged;

  @override
  Widget build(BuildContext context) {
    if (meters.length == 1) {
      return ListTile(
        contentPadding: EdgeInsets.zero,
        leading: const Icon(Icons.electrical_services_outlined),
        title: Text(meters.first.label),
      );
    }

    return DropdownButtonFormField<int>(
      initialValue: selectedId,
      decoration: const InputDecoration(
        labelText: 'Compteur',
        prefixIcon: Icon(Icons.electrical_services_outlined),
      ),
      items: [
        for (final meter in meters)
          DropdownMenuItem(value: meter.id, child: Text(meter.label)),
      ],
      onChanged: (value) {
        if (value != null) onChanged(value);
      },
    );
  }
}
