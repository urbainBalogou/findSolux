import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:shared_preferences/shared_preferences.dart';

const _themeModeKey = 'appearance.theme_mode';

/// Préférence d'apparence locale. Le mode système reste le choix par défaut.
class ThemeModeController extends Notifier<ThemeMode> {
  var _restored = false;

  @override
  ThemeMode build() {
    if (!_restored) {
      _restored = true;
      unawaited(_restore());
    }
    return ThemeMode.system;
  }

  Future<void> setMode(ThemeMode mode) async {
    state = mode;
    try {
      await SharedPreferencesAsync().setString(_themeModeKey, mode.name);
    } on Object {
      // Le changement reste actif si le stockage est momentanément indisponible.
    }
  }

  Future<void> _restore() async {
    try {
      final saved = await SharedPreferencesAsync().getString(_themeModeKey);
      final mode = ThemeMode.values
          .where((value) => value.name == saved)
          .firstOrNull;
      if (mode != null) state = mode;
    } on Object {
      // Le thème du système reste appliqué si le stockage est indisponible.
    }
  }
}

final themeModeProvider = NotifierProvider<ThemeModeController, ThemeMode>(
  ThemeModeController.new,
);
