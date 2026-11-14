const { defineConfig } = require('eslint/config');
const expoConfig = require('eslint-config-expo/flat');
const prettier = require('eslint-config-prettier');

module.exports = defineConfig([
  expoConfig,
  prettier,
  { ignores: ['dist/*', '.expo/*'] },
  {
    rules: {
      // Sens de lecture : toujours des propriétés logiques (marginStart, paddingEnd…).
      'no-restricted-syntax': [
        'error',
        {
          // Seulement dans les styles : StyleSheet.create(...) et les props « style ».
          selector:
            ":matches(CallExpression[callee.property.name='create'], JSXAttribute[name.name=/style$/i]) Property[key.name=/^(margin|padding)(Left|Right)$|^(left|right)$|^border(Left|Right)(Width|Color)$|^border(Top|Bottom)(Left|Right)Radius$/]",
          message:
            'Utiliser les propriétés logiques (marginStart, paddingEnd, start, end…) pour le sens droite à gauche.',
        },
      ],
    },
  },
]);
