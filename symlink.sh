#!/bin/bash

# BB Toolbox - Symlink Setup Script
# Creates a symlink from WordPress plugins directory to the src folder for development

set -e

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
CYAN='\033[0;36m'
NC='\033[0m' # No Color

# Get script directory
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
SRC_DIR="$SCRIPT_DIR/src"
PLUGIN_NAME="bb-toolbox"

# Default WordPress plugins path (can be overridden with argument)
DEFAULT_WP_PLUGINS="/Users/ingoschmid/Dropbox/BB Server/htdocs/blueprint-site/app/public/wp-content/plugins"

echo -e "${YELLOW}========================================${NC}"
echo -e "${YELLOW}  BB Toolbox - Symlink Setup${NC}"
echo -e "${YELLOW}========================================${NC}"
echo ""

# Check for WordPress plugins path argument or use default
if [ -n "$1" ]; then
    WP_PLUGINS_DIR="$1"
else
    WP_PLUGINS_DIR="$DEFAULT_WP_PLUGINS"
fi

echo -e "${CYAN}Source:${NC} $SRC_DIR"
echo -e "${CYAN}Target:${NC} $WP_PLUGINS_DIR/$PLUGIN_NAME"
echo ""

# Check if src directory exists
if [ ! -d "$SRC_DIR" ]; then
    echo -e "${RED}Error: src directory not found at $SRC_DIR${NC}"
    exit 1
fi

# Check if WordPress plugins directory exists
if [ ! -d "$WP_PLUGINS_DIR" ]; then
    echo -e "${RED}Error: WordPress plugins directory not found at $WP_PLUGINS_DIR${NC}"
    echo ""
    echo -e "Usage: $0 [path-to-wp-plugins-directory]"
    echo -e "Example: $0 /path/to/wordpress/wp-content/plugins"
    exit 1
fi

# Check if symlink or directory already exists
SYMLINK_PATH="$WP_PLUGINS_DIR/$PLUGIN_NAME"

if [ -L "$SYMLINK_PATH" ]; then
    echo -e "${YELLOW}Symlink already exists. Removing old symlink...${NC}"
    rm "$SYMLINK_PATH"
elif [ -d "$SYMLINK_PATH" ]; then
    echo -e "${RED}Error: A directory (not symlink) already exists at $SYMLINK_PATH${NC}"
    echo -e "Please remove or rename it manually before running this script."
    exit 1
fi

# Create symlink
echo -e "${YELLOW}Creating symlink...${NC}"
ln -s "$SRC_DIR" "$SYMLINK_PATH"

# Verify symlink was created
if [ -L "$SYMLINK_PATH" ]; then
    echo ""
    echo -e "${GREEN}========================================${NC}"
    echo -e "${GREEN}  Symlink created successfully!${NC}"
    echo -e "${GREEN}========================================${NC}"
    echo ""
    echo -e "The plugin is now linked for development."
    echo -e "Any changes to ${CYAN}src/${NC} will be reflected immediately in WordPress."
    echo ""
    echo -e "${YELLOW}Next steps:${NC}"
    echo -e "  1. Go to WordPress Admin → Plugins"
    echo -e "  2. Activate 'BB Toolbox'"
    echo -e "  3. Navigate to BB Toolbox → License Manager"
    echo ""
else
    echo -e "${RED}Error: Failed to create symlink${NC}"
    exit 1
fi
