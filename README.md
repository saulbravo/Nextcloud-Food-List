# Food List - Nextcloud App

A Nextcloud app for tracking long-term household items and monitoring when you need to rebuy them.

## Features

- **Item Tracking**: Add household items with custom icons
- **Date Management**: Track when items were added and reset dates when restocked
- **Progress Tracking**: Visual progress bars showing how long items last
- **Average Calculation**: Automatically calculates average duration after multiple resets
- **Categories**: Organize items into categories
- **Expiration Alerts**: Dates turn red when items are due for restocking
- **Responsive Design**: Works on desktop and mobile devices

## Installation

1. Copy this app to your Nextcloud `apps` directory:
   ```bash
   cp -r foodlist /path/to/nextcloud/apps/
   ```

2. Enable the app in Nextcloud Admin settings

3. Install dependencies and build:
   ```bash
   cd apps/foodlist
   npm install
   npm run build
   ```

4. The app will appear in your Nextcloud navigation menu

## Usage

1. **Adding Items**: Type an item name in the search bar and press Enter or click the + button. If the item doesn't exist, a modal will open to configure it.

2. **Setting Estimated Days**: When adding a new item, you can optionally set an estimated number of days it should last.

3. **Resetting Dates**: When you restock an item, click on the date below the item icon and confirm the reset.

4. **Viewing Progress**: Items with estimated or average days will show a progress bar indicating how much time is remaining.

5. **Changing Icons**: Click on an item's icon to change it from the available household icons.

6. **Categories**: Use the category filter dropdown to organize and filter items.

7. **Expired Items**: When an item's progress bar reaches zero, the date will turn red to indicate it's time to restock.

## Development

### Building

```bash
npm run build
```

### Development Mode

```bash
npm run dev
```

## Requirements

- Nextcloud 28+
- PHP 8.0+
- MySQL/MariaDB or PostgreSQL

## License

AGPL-3.0

