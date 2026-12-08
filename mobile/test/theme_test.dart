import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'helpers/test_app.dart';

void main() {
  testWidgets('le mode sombre se choisit depuis le compte', (tester) async {
    await pumpApp(tester);

    await tester.tap(find.text('Compte'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Apparence'));
    await tester.pumpAndSettle();

    expect(find.text('Selon le système'), findsWidgets);
    expect(find.text('Mode clair'), findsOneWidget);
    expect(find.text('Mode sombre'), findsOneWidget);

    await tester.tap(find.text('Mode sombre'));
    await tester.pumpAndSettle();

    final app = tester.widget<MaterialApp>(find.byType(MaterialApp));
    expect(app.themeMode, ThemeMode.dark);
    expect(
      Theme.of(tester.element(find.text('Mon compte'))).brightness,
      Brightness.dark,
    );
  });
}
