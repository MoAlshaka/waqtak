import 'package:flutter/material.dart';

import 'main.dart';
import 'models.dart';
import 'store.dart';
import 'theme.dart';

Future<void> showBlockEditor(BuildContext context, {TimeBlock? block, String? date}) {
  return showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    builder: (_) => BlockEditorSheet(block: block, date: date),
  );
}

Future<void> showTaskEditor(BuildContext context, {Task? task, String? date}) {
  return showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    builder: (_) => TaskEditorSheet(task: task, date: date),
  );
}

class BlockEditorSheet extends StatefulWidget {
  const BlockEditorSheet({super.key, this.block, this.date});

  final TimeBlock? block;
  final String? date;

  @override
  State<BlockEditorSheet> createState() => _BlockEditorSheetState();
}

class _BlockEditorSheetState extends State<BlockEditorSheet> {
  late final TextEditingController _title;
  late final TextEditingController _notes;
  late TimeOfDay _start;
  late TimeOfDay _end;
  late String _date;
  int? _categoryId;
  int _lead = 10;
  String _recurrence = 'none';
  final Set<int> _days = {1};
  String _scope = 'single';
  String? _error;
  bool _saving = false;

  @override
  void initState() {
    super.initState();
    final block = widget.block;
    _title = TextEditingController(text: block?.title ?? '');
    _notes = TextEditingController(text: block?.notes ?? '');
    _date = block?.date ?? widget.date ?? AppState.formatDate(DateTime.now());
    _start = _parse(block?.startTime ?? '09:00');
    _end = _parse(block?.endTime ?? '10:30');
    _categoryId = block?.categoryId ?? block?.category?.id;
    _lead = block?.reminderLeadMinutes ?? 10;
    _recurrence = block?.recurrence ?? 'none';
    if (block?.recurrenceDays != null && block!.recurrenceDays!.isNotEmpty) {
      _days
        ..clear()
        ..addAll(block.recurrenceDays!);
    }
  }

  static TimeOfDay _parse(String value) {
    final parts = value.split(':');
    return TimeOfDay(hour: int.tryParse(parts[0]) ?? 9, minute: int.tryParse(parts.length > 1 ? parts[1] : '0') ?? 0);
  }

  static String _format(TimeOfDay time) =>
      '${time.hour.toString().padLeft(2, '0')}:${time.minute.toString().padLeft(2, '0')}';

  Future<void> _pickTime(bool isStart) async {
    final picked = await showTimePicker(
      context: context,
      initialTime: isStart ? _start : _end,
      builder: (context, child) => Theme(
        data: Theme.of(context).copyWith(
          timePickerTheme: const TimePickerThemeData(backgroundColor: Tokens.ink900),
        ),
        child: child ?? const SizedBox.shrink(),
      ),
    );
    if (picked != null) setState(() => isStart ? _start = picked : _end = picked);
  }

  Future<void> _save() async {
    final state = AppScope.of(context);
    final s = AppStrings.of(context);

    if (_title.text.trim().isEmpty) {
      setState(() => _error = s('title'));
      return;
    }

    setState(() {
      _saving = true;
      _error = null;
    });

    final body = {
      'title': _title.text.trim(),
      'notes': _notes.text.trim().isEmpty ? null : _notes.text.trim(),
      'date': _date,
      'start_time': _format(_start),
      'end_time': _format(_end),
      'category_id': _categoryId,
      'reminder_lead_minutes': _lead,
      'recurrence': _recurrence,
      'recurrence_days': _recurrence == 'weekly' ? _days.toList() : null,
    };

    final error = await state.saveBlock(body, id: widget.block?.id, scope: _scope);

    if (!mounted) return;
    if (error != null) {
      setState(() {
        _saving = false;
        _error = error;
      });
      return;
    }
    Navigator.of(context).pop();
  }

  Future<void> _delete() async {
    final state = AppScope.of(context);
    final block = widget.block;
    if (block == null) return;

    final scope = block.seriesId == null ? 'single' : await _askScope();
    if (scope == null) return;

    await state.deleteBlock(block.id, scope: scope);
    if (mounted) Navigator.of(context).pop();
  }

  Future<String?> _askScope() {
    final s = AppStrings.of(context);
    return showDialog<String>(
      context: context,
      builder: (context) => AlertDialog(
        backgroundColor: Tokens.ink900,
        title: Text(s('repeatsQuestion'), style: const TextStyle(fontSize: 16)),
        content: Text(
          s('repeatsQuestion'),
          style: const TextStyle(fontSize: 13, color: Tokens.textMuted),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context), child: Text(s('cancel'))),
          TextButton(onPressed: () => Navigator.pop(context, 'single'), child: Text(s('thisOne'))),
          TextButton(onPressed: () => Navigator.pop(context, 'series'), child: Text(s('wholeSeries'))),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final s = AppStrings.of(context);
    final state = AppScope.of(context);

    return Padding(
      padding: EdgeInsets.only(bottom: MediaQuery.of(context).viewInsets.bottom),
      child: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(18, 18, 18, 26),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(
                    s(widget.block == null ? 'newBlock' : 'editBlock'),
                    style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700),
                  ),
                ),
                if (widget.block != null)
                  IconButton(
                    onPressed: _delete,
                    icon: const Icon(Icons.delete_outline_rounded, color: Tokens.rose),
                  ),
                IconButton(
                  onPressed: () => Navigator.of(context).pop(),
                  icon: const Icon(Icons.close_rounded, color: Tokens.textMuted),
                ),
              ],
            ),
            const SizedBox(height: 8),
            TextField(
              controller: _title,
              decoration: InputDecoration(labelText: s('title')),
              textInputAction: TextInputAction.next,
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: () => _pickTime(true),
                    icon: const Icon(Icons.schedule_rounded, size: 15),
                    label: Text('${s('from')} ${_format(_start)}'),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: () => _pickTime(false),
                    icon: const Icon(Icons.schedule_rounded, size: 15),
                    label: Text('${s('to')} ${_format(_end)}'),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            OutlinedButton.icon(
              onPressed: () async {
                final picked = await showDatePicker(
                  context: context,
                  initialDate: DateTime.parse(_date),
                  firstDate: DateTime(2020),
                  lastDate: DateTime(2100),
                );
                if (picked != null) setState(() => _date = AppState.formatDate(picked));
              },
              icon: const Icon(Icons.calendar_today_rounded, size: 15),
              label: Text('${s('date')}: $_date'),
            ),
            const SizedBox(height: 14),
            if (state.categories.isNotEmpty) ...[
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  ChoiceChip(
                    label: Text(s('noCategory')),
                    selected: _categoryId == null,
                    onSelected: (_) => setState(() => _categoryId = null),
                    selectedColor: Tokens.primary.withValues(alpha: 0.18),
                    backgroundColor: Colors.white.withValues(alpha: 0.04),
                    side: const BorderSide(color: Tokens.line),
                  ),
                  ...state.categories.map(
                    (category) => ChoiceChip(
                      avatar: CircleAvatar(backgroundColor: hexColorOf(category.color), radius: 5),
                      label: Text(category.name),
                      selected: _categoryId == category.id,
                      onSelected: (_) => setState(() => _categoryId = category.id),
                      selectedColor: hexColorOf(category.color).withValues(alpha: 0.2),
                      backgroundColor: Colors.white.withValues(alpha: 0.04),
                      side: const BorderSide(color: Tokens.line),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 14),
            ],
            DropdownButtonFormField<int>(
              initialValue: _lead,
              decoration: InputDecoration(labelText: s('reminder')),
              items: [-1, 0, 5, 10, 15, 30, 60]
                  .map((value) => DropdownMenuItem(
                        value: value,
                        child: Text(
                          value < 0
                              ? s('noReminder')
                              : value == 0
                                  ? s('onTime')
                                  : '$value ${s('minBefore')}',
                          style: const TextStyle(fontSize: 13),
                        ),
                      ))
                  .toList(),
              onChanged: (value) => setState(() => _lead = value ?? 10),
            ),
            const SizedBox(height: 12),
            DropdownButtonFormField<String>(
              initialValue: _recurrence,
              decoration: InputDecoration(labelText: s('repeat')),
              items: [
                DropdownMenuItem(value: 'none', child: Text(s('never'), style: const TextStyle(fontSize: 13))),
                DropdownMenuItem(value: 'daily', child: Text(s('daily'), style: const TextStyle(fontSize: 13))),
                DropdownMenuItem(value: 'weekly', child: Text(s('weekly'), style: const TextStyle(fontSize: 13))),
              ],
              onChanged: (value) => setState(() => _recurrence = value ?? 'none'),
            ),
            if (_recurrence == 'weekly') ...[
              const SizedBox(height: 12),
              Text(s('days'), style: const TextStyle(fontSize: 12.5, color: Tokens.textMuted)),
              const SizedBox(height: 6),
              Wrap(
                spacing: 6,
                children: [
                  for (var iso = 1; iso <= 7; iso++)
                    FilterChip(
                      label: Text(s.weekdaysShort[iso % 7], style: const TextStyle(fontSize: 11)),
                      selected: _days.contains(iso),
                      onSelected: (selected) => setState(() {
                        if (selected) {
                          _days.add(iso);
                        } else {
                          _days.remove(iso);
                        }
                      }),
                      selectedColor: Tokens.primary.withValues(alpha: 0.2),
                      backgroundColor: Colors.white.withValues(alpha: 0.04),
                      side: const BorderSide(color: Tokens.line),
                    ),
                ],
              ),
            ],
            if (widget.block?.seriesId != null) ...[
              const SizedBox(height: 12),
              DropdownButtonFormField<String>(
                initialValue: _scope,
                decoration: InputDecoration(labelText: s('repeatsQuestion')),
                items: [
                  DropdownMenuItem(value: 'single', child: Text(s('thisOne'), style: const TextStyle(fontSize: 13))),
                  DropdownMenuItem(value: 'series', child: Text(s('wholeSeries'), style: const TextStyle(fontSize: 13))),
                ],
                onChanged: (value) => setState(() => _scope = value ?? 'single'),
              ),
            ],
            const SizedBox(height: 12),
            TextField(
              controller: _notes,
              minLines: 2,
              maxLines: 4,
              decoration: InputDecoration(labelText: s('notes')),
            ),
            if (_error != null) ...[
              const SizedBox(height: 10),
              Text(_error!, style: const TextStyle(fontSize: 12, color: Tokens.rose)),
            ],
            const SizedBox(height: 18),
            FilledButton(
              onPressed: _saving ? null : _save,
              child: Text(s('save')),
            ),
          ],
        ),
      ),
    );
  }
}

class TaskEditorSheet extends StatefulWidget {
  const TaskEditorSheet({super.key, this.task, this.date});

  final Task? task;
  final String? date;

  @override
  State<TaskEditorSheet> createState() => _TaskEditorSheetState();
}

class _TaskEditorSheetState extends State<TaskEditorSheet> {
  late final TextEditingController _title;
  late final TextEditingController _notes;
  late String _date;
  late TimeOfDay _time;
  String _priority = 'normal';
  int _lead = 30;
  int? _categoryId;
  String? _error;
  bool _saving = false;

  @override
  void initState() {
    super.initState();
    final task = widget.task;
    _title = TextEditingController(text: task?.title ?? '');
    _notes = TextEditingController(text: task?.notes ?? '');
    _date = task?.dueDate ?? widget.date ?? AppState.formatDate(DateTime.now());
    _time = _BlockEditorStateParse(task?.dueTime ?? '18:00');
    _priority = task?.priority ?? 'normal';
    _lead = task?.reminderLeadMinutes ?? 30;
    _categoryId = task?.categoryId ?? task?.category?.id;
  }

  static TimeOfDay _BlockEditorStateParse(String value) {
    final parts = value.split(':');
    return TimeOfDay(hour: int.tryParse(parts[0]) ?? 18, minute: int.tryParse(parts.length > 1 ? parts[1] : '0') ?? 0);
  }

  Future<void> _save() async {
    final state = AppScope.of(context);
    final s = AppStrings.of(context);

    if (_title.text.trim().isEmpty) {
      setState(() => _error = s('title'));
      return;
    }

    setState(() {
      _saving = true;
      _error = null;
    });

    final error = await state.saveTask({
      'title': _title.text.trim(),
      'notes': _notes.text.trim().isEmpty ? null : _notes.text.trim(),
      'due_date': _date,
      'due_time': '${_time.hour.toString().padLeft(2, '0')}:${_time.minute.toString().padLeft(2, '0')}',
      'priority': _priority,
      'category_id': _categoryId,
      'reminder_lead_minutes': _lead,
    }, id: widget.task?.id);

    if (!mounted) return;
    if (error != null) {
      setState(() {
        _saving = false;
        _error = error;
      });
      return;
    }
    Navigator.of(context).pop();
  }

  @override
  Widget build(BuildContext context) {
    final s = AppStrings.of(context);
    final state = AppScope.of(context);

    return Padding(
      padding: EdgeInsets.only(bottom: MediaQuery.of(context).viewInsets.bottom),
      child: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(18, 18, 18, 26),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(
                    s(widget.task == null ? 'newTask' : 'tasks'),
                    style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700),
                  ),
                ),
                if (widget.task != null)
                  IconButton(
                    onPressed: () async {
                      await state.deleteTask(widget.task!.id);
                      if (context.mounted) Navigator.of(context).pop();
                    },
                    icon: const Icon(Icons.delete_outline_rounded, color: Tokens.rose),
                  ),
                IconButton(
                  onPressed: () => Navigator.of(context).pop(),
                  icon: const Icon(Icons.close_rounded, color: Tokens.textMuted),
                ),
              ],
            ),
            const SizedBox(height: 8),
            TextField(controller: _title, decoration: InputDecoration(labelText: s('title'))),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: () async {
                      final picked = await showDatePicker(
                        context: context,
                        initialDate: DateTime.parse(_date),
                        firstDate: DateTime(2020),
                        lastDate: DateTime(2100),
                      );
                      if (picked != null) setState(() => _date = AppState.formatDate(picked));
                    },
                    icon: const Icon(Icons.calendar_today_rounded, size: 15),
                    label: Text(_date, style: const TextStyle(fontSize: 12)),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: () async {
                      final picked = await showTimePicker(context: context, initialTime: _time);
                      if (picked != null) setState(() => _time = picked);
                    },
                    icon: const Icon(Icons.schedule_rounded, size: 15),
                    label: Text(
                      '${_time.hour.toString().padLeft(2, '0')}:${_time.minute.toString().padLeft(2, '0')}',
                      style: const TextStyle(fontSize: 12),
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            DropdownButtonFormField<String>(
              initialValue: _priority,
              decoration: InputDecoration(labelText: s('priority')),
              items: ['low', 'normal', 'high', 'urgent']
                  .map((value) => DropdownMenuItem(
                        value: value,
                        child: Text(s(value), style: const TextStyle(fontSize: 13)),
                      ))
                  .toList(),
              onChanged: (value) => setState(() => _priority = value ?? 'normal'),
            ),
            const SizedBox(height: 12),
            DropdownButtonFormField<int>(
              initialValue: _lead,
              decoration: InputDecoration(labelText: s('reminder')),
              items: [-1, 0, 10, 30, 60, 180, 1440]
                  .map((value) => DropdownMenuItem(
                        value: value,
                        child: Text(
                          value < 0
                              ? s('noReminder')
                              : value == 0
                                  ? s('onTime')
                                  : value == 1440
                                      ? s('dayBefore')
                                      : '$value ${s('minBefore')}',
                          style: const TextStyle(fontSize: 13),
                        ),
                      ))
                  .toList(),
              onChanged: (value) => setState(() => _lead = value ?? 30),
            ),
            if (state.categories.isNotEmpty) ...[
              const SizedBox(height: 14),
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  ChoiceChip(
                    label: Text(s('noCategory')),
                    selected: _categoryId == null,
                    onSelected: (_) => setState(() => _categoryId = null),
                    selectedColor: Tokens.primary.withValues(alpha: 0.18),
                    backgroundColor: Colors.white.withValues(alpha: 0.04),
                    side: const BorderSide(color: Tokens.line),
                  ),
                  ...state.categories.map(
                    (category) => ChoiceChip(
                      avatar: CircleAvatar(backgroundColor: hexColorOf(category.color), radius: 5),
                      label: Text(category.name),
                      selected: _categoryId == category.id,
                      onSelected: (_) => setState(() => _categoryId = category.id),
                      selectedColor: hexColorOf(category.color).withValues(alpha: 0.2),
                      backgroundColor: Colors.white.withValues(alpha: 0.04),
                      side: const BorderSide(color: Tokens.line),
                    ),
                  ),
                ],
              ),
            ],
            const SizedBox(height: 12),
            TextField(
              controller: _notes,
              minLines: 2,
              maxLines: 4,
              decoration: InputDecoration(labelText: s('notes')),
            ),
            if (_error != null) ...[
              const SizedBox(height: 10),
              Text(_error!, style: const TextStyle(fontSize: 12, color: Tokens.rose)),
            ],
            const SizedBox(height: 18),
            FilledButton(onPressed: _saving ? null : _save, child: Text(s('save'))),
          ],
        ),
      ),
    );
  }
}

Color hexColorOf(String hex) {
  final cleaned = hex.replaceAll('#', '');
  final value = int.tryParse(cleaned.length == 6 ? 'FF$cleaned' : cleaned, radix: 16);
  return Color(value ?? 0xFF5B8CFF);
}
