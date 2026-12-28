/** @type {import('stylelint').Config} */
export default {
  extends: ['stylelint-config-standard'],
  plugins: ['stylelint-declaration-strict-value'],
  rules: {
    'custom-property-pattern': null,
    // Tema i plugin koriste BEM s dvostrukom crtom, npr. zaglavlje__naziv.
    'selector-class-pattern': [
      '^[a-z][a-z0-9]*(-[a-z0-9]+)*(__[a-z0-9]+(-[a-z0-9]+)*)?(--[a-z0-9]+(-[a-z0-9]+)*)?$',
      { message: 'Očekivan je kebab-case ili BEM naziv klase' },
    ],
    'color-no-hex': true,
    'color-named': 'never',
    'function-disallowed-list': ['rgb', 'rgba', 'hsl', 'hsla'],
    'scale-unlimited/declaration-strict-value': [
      [
        '/color$/',
        'fill',
        'stroke',
        'background',
        'background-color',
        'border',
        'border-color',
        'border-top',
        'border-right',
        'border-bottom',
        'border-left',
        'font-family',
        'font-size',
        'border-radius',
        'gap',
        'row-gap',
        'column-gap',
        '/^margin/',
        '/^padding/',
        'box-shadow',
      ],
      {
        ignoreValues: [
          '0',
          'auto',
          'inherit',
          'initial',
          'unset',
          'currentColor',
          'transparent',
          'none',
          '/^var\\(/',
          '/^-?\\d+(\\.\\d+)?%$/',
        ],
      },
    ],
  },
  overrides: [
    {
      // Samo datoteka tokena smije imati sirove vrijednosti.
      files: ['**/tokeni.css'],
      rules: {
        'color-no-hex': null,
        'color-named': null,
        'function-disallowed-list': null,
        'scale-unlimited/declaration-strict-value': null,
      },
    },
    {
      // Privremeno, dok korak tokena ne prebaci postojeći CSS na tokene.
      // Ukloniti u koraku dizajn tokena.
      files: [
        'wp-content/themes/farmaceut/assets/css/glavni.css',
        'wp-content/themes/farmaceut/style.css',
        'wp-content/plugins/farmaceut-cjenik/assets/css/cjenik-frontend.css',
      ],
      rules: {
        'color-no-hex': null,
        'color-named': null,
        'function-disallowed-list': null,
        'scale-unlimited/declaration-strict-value': null,
      },
    },
  ],
};
