import 'dart:ui' show FontFeature;

import 'package:flutter/material.dart';

import '../models.dart';
import '../strings.dart';
import '../theme.dart';

Color hexColor(String hex) {
  final cleaned = hex.replaceAll('#', '');
  final value = int.tryParse(cleaned.length == 6 ? 'FF$cleaned' : cleaned, radix: 16);
  return Color(value ?? 0xFF5B8CFF);
}

String formatMinutes(int minutes, S s) {
  if (minutes < 60) return '$minutes ${s('minutes')}';
  final hours = minutes ~/ 60;
  final rest = minutes % 60;
  return rest == 0
      ? '$hours ${s('hours')}'
      : '$hours:${rest.toString().padLeft(2, '0')} ${s('hours')}';
}

String dateLabel(String date, S s) {
  final parsed = DateTime.parse(date);
  final weekday = s.weekdays[parsed.weekday % 7];
  return '$weekday ${parsed.day} ${s.months[parsed.month - 1]}';
}

String shortDate(String date, S s) {
  final parsed = DateTime.parse(date);
  return '${parsed.day} ${s.months[parsed.month - 1]}';
}

class SectionCard extends StatelessWidget {
  const SectionCard({super.key, required this.child, this.padding = const EdgeInsets.all(Tokens.gap5)});

  final Widget child;
  final EdgeInsets padding;

  @override
  Widget build(BuildContext context) {
    return Container(
      decoration: BoxDecoration(
        gradient: Tokens.surfaceGradient,
        borderRadius: BorderRadius.circular(Tokens.radiusLg),
        border: Border.all(color: Tokens.line),
      ),
      padding: padding,
      child: child,
    );
  }
}

class StatTile extends StatelessWidget {
  const StatTile({
    super.key,
    required this.label,
    required this.value,
    required this.icon,
    this.tone,
  });

  final String label;
  final String value;
  final IconData icon;
  final Color? tone;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      decoration: BoxDecoration(
        color: tone == null ? Colors.white.withValues(alpha: 0.03) : tone!.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(Tokens.radiusMd),
        border: Border.all(color: tone == null ? Tokens.line : tone!.withValues(alpha: 0.3)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(icon, size: 14, color: Tokens.textDim),
              const SizedBox(width: 6),
              Expanded(
                child: Text(
                  label,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontSize: 11.5, color: Tokens.textDim),
                ),
              ),
            ],
          ),
          const SizedBox(height: 6),
          Text(
            value,
            style: TextStyle(
              fontSize: 24,
              fontWeight: FontWeight.w700,
              letterSpacing: -0.5,
              color: tone ?? Tokens.text,
            ),
          ),
        ],
      ),
    );
  }
}

class Tag extends StatelessWidget {
  const Tag({super.key, required this.label, this.color, this.icon});

  final String label;
  final Color? color;
  final IconData? icon;

  @override
  Widget build(BuildContext context) {
    final tone = color ?? Tokens.textMuted;
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: tone.withValues(alpha: 0.13),
        borderRadius: BorderRadius.circular(999),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          if (icon != null) ...[
            Icon(icon, size: 11, color: tone),
            const SizedBox(width: 4),
          ],
          Text(label, style: TextStyle(fontSize: 11, color: tone, fontWeight: FontWeight.w500)),
        ],
      ),
    );
  }
}

class BlockCard extends StatelessWidget {
  const BlockCard({super.key, required this.block, required this.s, this.onTap});

  final TimeBlock block;
  final S s;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final color = block.category == null ? Tokens.primary : hexColor(block.category!.color);
    final isNow = block.isNow();
    final isPast = block.isPast && !isNow;

    return Opacity(
      opacity: isPast ? 0.6 : 1,
      child: GestureDetector(
        onTap: onTap,
        child: Container(
          margin: const EdgeInsets.only(bottom: Tokens.gap3),
          decoration: BoxDecoration(
            color: isNow ? Tokens.mint.withValues(alpha: 0.12) : Colors.white.withValues(alpha: 0.035),
            borderRadius: BorderRadius.circular(Tokens.radiusMd),
            border: Border.all(
              color: isNow ? Tokens.mint.withValues(alpha: 0.45) : Tokens.line,
            ),
            boxShadow: isNow
                ? [BoxShadow(color: Tokens.mint.withValues(alpha: 0.16), blurRadius: 26, offset: const Offset(0, 12))]
                : null,
          ),
          child: IntrinsicHeight(
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Container(
                  width: 4,
                  decoration: BoxDecoration(
                    color: color,
                    borderRadius: const BorderRadius.horizontal(
                      right: Radius.circular(Tokens.radiusMd),
                      left: Radius.zero,
                    ),
                  ),
                ),
                Expanded(
                  child: Padding(
                    padding: const EdgeInsets.fromLTRB(14, 12, 14, 12),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Expanded(
                              child: Text(
                                block.title,
                                style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w600),
                                maxLines: 2,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                            const SizedBox(width: 8),
                            Text(
                              '${block.startTime}–${block.endTime}',
                              textDirection: TextDirection.ltr,
                              style: const TextStyle(
                                fontSize: 12,
                                color: Tokens.textMuted,
                                fontFeatures: [FontFeature.tabularFigures()],
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 8),
                        Wrap(
                          spacing: 6,
                          runSpacing: 6,
                          children: [
                            if (block.category != null) Tag(label: block.category!.name, color: color),
                            Tag(
                              label: formatMinutes(
                                block.durationMinutes == 0
                                    ? block.endsAt.difference(block.startsAt).inMinutes
                                    : block.durationMinutes,
                                s,
                              ),
                              icon: Icons.schedule_rounded,
                            ),
                            if (block.reminderLeadMinutes >= 0)
                              Tag(
                                label: block.reminderLeadMinutes == 0
                                    ? s('onTime')
                                    : '${block.reminderLeadMinutes} ${s('minBefore')}',
                                icon: Icons.notifications_active_outlined,
                              ),
                            if (block.repeats)
                              Tag(
                                label: block.recurrence == 'daily' ? s('daily') : s('weekly'),
                                icon: Icons.repeat_rounded,
                              ),
                            if (isNow) Tag(label: s('now'), color: Tokens.mint, icon: Icons.play_arrow_rounded),
                          ],
                        ),
                        if (block.notes != null && block.notes!.isNotEmpty) ...[
                          const SizedBox(height: 8),
                          Text(
                            block.notes!,
                            style: const TextStyle(fontSize: 12.5, color: Tokens.textMuted),
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                          ),
                        ],
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class TaskRow extends StatelessWidget {
  const TaskRow({
    super.key,
    required this.task,
    required this.s,
    required this.onToggle,
    this.onTap,
  });

  final Task task;
  final S s;
  final VoidCallback onToggle;
  final VoidCallback? onTap;

  Color get _priorityColor => switch (task.priority) {
        'urgent' => Tokens.rose,
        'high' => Tokens.amber,
        'low' => Tokens.textDim,
        _ => Tokens.primary,
      };

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(Tokens.radiusSm),
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 4),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            GestureDetector(
              onTap: onToggle,
              child: Container(
                width: 24,
                height: 24,
                margin: const EdgeInsets.only(top: 2),
                decoration: BoxDecoration(
                  color: task.done ? Tokens.mint : Colors.transparent,
                  borderRadius: BorderRadius.circular(7),
                  border: Border.all(
                    color: task.done ? Tokens.mint : Colors.white.withValues(alpha: 0.28),
                    width: 1.5,
                  ),
                ),
                child: task.done
                    ? const Icon(Icons.check_rounded, size: 15, color: Color(0xFF06251C))
                    : null,
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    task.title,
                    style: TextStyle(
                      fontSize: 14.5,
                      fontWeight: FontWeight.w500,
                      color: task.done ? Tokens.textDim : Tokens.text,
                      decoration: task.done ? TextDecoration.lineThrough : null,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Row(
                    children: [
                      Container(
                        width: 7,
                        height: 7,
                        decoration: BoxDecoration(color: _priorityColor, shape: BoxShape.circle),
                      ),
                      const SizedBox(width: 6),
                      Text(
                        '${shortDate(task.dueDate, s)} · ${task.dueTime}',
                        textDirection: TextDirection.ltr,
                        style: TextStyle(
                          fontSize: 11.5,
                          color: task.isOverdue ? Tokens.rose : Tokens.textDim,
                        ),
                      ),
                      if (task.category != null) ...[
                        const SizedBox(width: 8),
                        Tag(label: task.category!.name, color: hexColor(task.category!.color)),
                      ],
                    ],
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class EmptyState extends StatelessWidget {
  const EmptyState({
    super.key,
    required this.icon,
    required this.title,
    required this.body,
    this.action,
  });

  final IconData icon;
  final String title;
  final String body;
  final Widget? action;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 32, horizontal: 16),
      child: Column(
        children: [
          Container(
            width: 66,
            height: 66,
            decoration: BoxDecoration(
              borderRadius: BorderRadius.circular(20),
              color: Tokens.primary.withValues(alpha: 0.14),
              border: Border.all(color: Tokens.primary.withValues(alpha: 0.24)),
            ),
            child: Icon(icon, color: Tokens.primary, size: 28),
          ),
          const SizedBox(height: 14),
          Text(title, style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w600)),
          const SizedBox(height: 6),
          Text(
            body,
            textAlign: TextAlign.center,
            style: const TextStyle(fontSize: 12.5, color: Tokens.textDim, height: 1.6),
          ),
          if (action != null) ...[const SizedBox(height: 16), action!],
        ],
      ),
    );
  }
}
