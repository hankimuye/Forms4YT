# YOOtheme Pro 5.0.59 compatibility

The owner supplied a legitimate WordPress theme ZIP for inspection. The previous
exact 5.0.58 version gate blocked the extension when the theme was upgraded.
Compared against 5.0.58, customizer.js, vue.js and theme.js differ only in the
version marker; the Builder and ElementType PHP classes are byte-identical.
The native element-modal extension event and customizer screen hook are unchanged.
The theme's customizer session listener changed; live WordPress AJAX behavior
still requires owner verification. No theme files are included or changed.

The plugin now explicitly supports 5.0.58 and 5.0.59. Compatibility gates, actual
Builder registration against both archives, PHP submission/renderer regression
tests and simulated frontend/editor tests pass. Other versions remain blocked.
