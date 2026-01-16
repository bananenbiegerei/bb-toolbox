# BB Toolbox

A WordPress plugin for managing premium plugin licenses (ACF Pro, WP Migrate DB Pro, Admin Columns Pro).

## Directory Structure

```
bb-toolbox/
├── src/                    # Source files (development)
│   ├── bb-toolbox.php      # Main plugin file
│   ├── includes/
│   │   ├── class-license-manager.php
│   │   └── class-license-activators.php
│   ├── admin/
│   │   └── class-admin.php
│   └── assets/
│       ├── css/admin.css
│       └── js/admin.js
├── dist/                   # Distribution files (generated)
├── symlink.sh              # Create symlink for development
├── package.sh              # Build distribution package
└── README.md
```

## Development Setup

### 1. Create Symlink

Run the symlink script to link the `src` folder to your WordPress plugins directory:

```bash
./symlink.sh
```

Or specify a custom WordPress plugins path:

```bash
./symlink.sh /path/to/wordpress/wp-content/plugins
```

### 2. Activate Plugin

1. Go to WordPress Admin → Plugins
2. Activate "BB Toolbox"
3. Navigate to BB Toolbox → License Manager

### 3. Make Changes

Edit files in the `src/` folder. Changes are reflected immediately in WordPress.

## Building for Distribution

Run the package script to create a distributable zip file:

```bash
./package.sh
```

This creates:
- `dist/bb-toolbox/` - Unzipped plugin folder
- `dist/bb-toolbox-X.X.X.zip` - Versioned zip file
- `dist/bb-toolbox-latest.zip` - Latest version zip

## Supported Plugins

| Plugin | Constant | Spelling |
|--------|----------|----------|
| ACF Pro | `ACF_PRO_LICENSE` | American |
| WP Migrate DB Pro | `WPMDB_LICENCE` | British |
| Admin Columns Pro | `ACP_LICENCE` | British |

## Adding More Plugins

Use the `bb_toolbox_supported_plugins` filter to add support for additional plugins:

```php
add_filter('bb_toolbox_supported_plugins', function($plugins) {
    $plugins['gravity_forms'] = [
        'name'        => 'Gravity Forms',
        'slug'        => 'gravity_forms',
        'plugin_file' => 'gravityforms/gravityforms.php',
        'constant'    => 'GF_LICENSE_KEY',
        'docs_url'    => 'https://docs.gravityforms.com/',
        'icon'        => 'dashicons-forms',
    ];
    return $plugins;
});
```

## License

GPL v2 or later
