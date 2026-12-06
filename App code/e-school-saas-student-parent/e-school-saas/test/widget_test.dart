import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:zolo_smart_school/ui/widgets/passwordHideShowButton.dart';

void main() {
  testWidgets('Password visibility control toggles the sign-in field',
      (tester) async {
    var hidden = true;
    await tester.pumpWidget(MaterialApp(
      home: Scaffold(
        body: StatefulBuilder(builder: (context, setState) {
          return TextField(
            obscureText: hidden,
            decoration: InputDecoration(
              suffixIcon: PasswordHideShowButton(
                hidePassword: hidden,
                onTap: () => setState(() => hidden = !hidden),
              ),
            ),
          );
        }),
      ),
    ));

    bool obscuresText() =>
        tester.widget<TextField>(find.byType(TextField)).obscureText;
    expect(obscuresText(), isTrue);
    await tester.tap(find.byType(PasswordHideShowButton));
    await tester.pump();
    expect(obscuresText(), isFalse);
    await tester.tap(find.byType(PasswordHideShowButton));
    await tester.pump();
    expect(obscuresText(), isTrue);
  });
}
