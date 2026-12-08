import 'package:flutter_test/flutter_test.dart';
import 'package:yuma_motor_mobile/main.dart';

void main() {
  testWidgets('App should build', (WidgetTester tester) async {
    await tester.pumpWidget(const YumaMotorApp());
  });
}
