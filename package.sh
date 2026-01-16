#!/bin/bash

# BB Toolbox - Package Script
# Creates a distributable version of the plugin in the dist folder

set -e

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Get script directory
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
SRC_DIR="$SCRIPT_DIR/src"
DIST_DIR="$SCRIPT_DIR/dist"
PLUGIN_NAME="bb-toolbox"

echo -e "${YELLOW}========================================${NC}"
echo -e "${YELLOW}  BB Toolbox - Package Script${NC}"
echo -e "${YELLOW}========================================${NC}"
echo ""

# Check if src directory exists
if [ ! -d "$SRC_DIR" ]; then
    echo -e "${RED}Error: src directory not found${NC}"
    exit 1
fi

# Clean dist directory
echo -e "${YELLOW}Cleaning dist directory...${NC}"
rm -rf "$DIST_DIR/$PLUGIN_NAME"
rm -f "$DIST_DIR/$PLUGIN_NAME.zip"
mkdir -p "$DIST_DIR/$PLUGIN_NAME"

# Copy files to dist
echo -e "${YELLOW}Copying files...${NC}"
cp -R "$SRC_DIR/"* "$DIST_DIR/$PLUGIN_NAME/"

# Remove development files if any
echo -e "${YELLOW}Removing development files...${NC}"
find "$DIST_DIR/$PLUGIN_NAME" -name ".DS_Store" -delete 2>/dev/null || true
find "$DIST_DIR/$PLUGIN_NAME" -name "*.map" -delete 2>/dev/null || true
find "$DIST_DIR/$PLUGIN_NAME" -name ".gitkeep" -delete 2>/dev/null || true

# Get version from main plugin file
VERSION=$(grep -o "Version: [0-9.]*" "$DIST_DIR/$PLUGIN_NAME/bb-toolbox.php" | cut -d' ' -f2)
echo -e "${GREEN}Version: $VERSION${NC}"

# Create zip file
echo -e "${YELLOW}Creating zip archive...${NC}"
cd "$DIST_DIR"
zip -r "$PLUGIN_NAME-$VERSION.zip" "$PLUGIN_NAME" -x "*.DS_Store"

# Also create a latest.zip for convenience
cp "$PLUGIN_NAME-$VERSION.zip" "$PLUGIN_NAME-latest.zip"

echo ""
echo -e "${GREEN}========================================${NC}"
echo -e "${GREEN}  Package created successfully!${NC}"
echo -e "${GREEN}========================================${NC}"
echo ""
echo -e "Output files:"
echo -e "  - ${GREEN}dist/$PLUGIN_NAME/${NC} (unzipped)"
echo -e "  - ${GREEN}dist/$PLUGIN_NAME-$VERSION.zip${NC}"
echo -e "  - ${GREEN}dist/$PLUGIN_NAME-latest.zip${NC}"
echo ""
