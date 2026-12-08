abstract final class AppMapStyles {
  /// Style sombre assorti au bleu nuit du logo.
  static const dark = '''
[
  {"elementType":"geometry","stylers":[{"color":"#08162F"}]},
  {"elementType":"labels.text.fill","stylers":[{"color":"#AEBBD2"}]},
  {"elementType":"labels.text.stroke","stylers":[{"color":"#08162F"}]},
  {"featureType":"administrative","elementType":"geometry.stroke","stylers":[{"color":"#344766"}]},
  {"featureType":"poi","elementType":"geometry","stylers":[{"color":"#102342"}]},
  {"featureType":"poi.park","elementType":"geometry","stylers":[{"color":"#12352F"}]},
  {"featureType":"road","elementType":"geometry","stylers":[{"color":"#1B2D4E"}]},
  {"featureType":"road","elementType":"geometry.stroke","stylers":[{"color":"#071127"}]},
  {"featureType":"road.highway","elementType":"geometry","stylers":[{"color":"#3A4F75"}]},
  {"featureType":"road.highway","elementType":"labels.text.fill","stylers":[{"color":"#FFF0C2"}]},
  {"featureType":"transit","elementType":"geometry","stylers":[{"color":"#142745"}]},
  {"featureType":"water","elementType":"geometry","stylers":[{"color":"#030D20"}]},
  {"featureType":"water","elementType":"labels.text.fill","stylers":[{"color":"#7F94B5"}]}
]
''';
}
