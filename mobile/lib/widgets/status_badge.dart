// Widget label status berbentuk pil (badge) dengan skema warna seragam dengan Web Admin.
import 'package:flutter/material.dart';

import '../core/theme.dart';

class StatusBadge extends StatelessWidget {
  final String status;
  final String label;

  const StatusBadge({
    super.key,
    required this.status,
    required this.label,
  });

  @override
  Widget build(BuildContext context) {
    Color bg;
    Color fg;

    switch (status) {
      case 'completed':
        bg = AppColors.successBg;
        fg = AppColors.successFg;
        break;
      case 'assigned':
      case 'on_progress':
        bg = AppColors.infoBg;
        fg = AppColors.infoFg;
        break;
      case 'cancelled':
        bg = AppColors.dangerBg;
        fg = AppColors.dangerFg;
        break;
      case 'pending':
      case 'open':
      default:
        bg = AppColors.warningBg;
        fg = AppColors.warningFg;
        break;
    }

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(999),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            width: 6,
            height: 6,
            decoration: BoxDecoration(
              color: fg,
              shape: BoxShape.circle,
            ),
          ),
          const SizedBox(width: 6),
          Text(
            label,
            style: TextStyle(
              color: fg,
              fontSize: 11.5,
              fontWeight: FontWeight.w700,
            ),
          ),
        ],
      ),
    );
  }
}
