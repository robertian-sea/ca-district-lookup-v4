# California Legislator Lookup WordPress Plugin

A WordPress plugin that allows users to find their California State Assembly and State Senate districts by entering their address.

**Version 3.0** - Now uses California's official Open Data from the CA Department of Education!

## Features

- Simple address lookup form
- Displays California State Assembly and State Senate districts
- Uses official California government data
- Clean, responsive design
- Easy to install and configure
- **No API key required** - works immediately out of the box!

## Installation

### Method 1: Upload via WordPress Admin

1. Download the `ca-legislator-lookup` folder
2. Zip the entire folder
3. In WordPress admin, go to **Plugins → Add New → Upload Plugin**
4. Choose the zip file and click **Install Now**
5. Click **Activate Plugin**

### Method 2: FTP Upload

1. Upload the entire `ca-legislator-lookup` folder to `/wp-content/plugins/` on your server
2. In WordPress admin, go to **Plugins**
3. Find "California Legislator Lookup" and click **Activate**

## Usage

Add the shortcode to any page or post where you want the lookup form to appear:

```
[ca_legislator_lookup]
```

### Adding to a Page

1. Create a new page or edit an existing one
2. Add the shortcode `[ca_legislator_lookup]` in the content
3. Publish or update the page

That's it! No configuration needed.

## How It Works

1. User enters their California address (street, city, ZIP code)
2. Plugin geocodes the address to get latitude/longitude coordinates using OpenStreetMap
3. Plugin queries California's official ArcGIS FeatureServer with the coordinates
4. California's official data returns the Assembly and Senate districts
5. Plugin displays the district numbers with links to find representatives

## Data Sources

This plugin uses California's official government data:
- **Legislative Districts**: California Department of Education GIS Services
- **Maintained by**: California Citizens Redistricting Commission (2021 redistricting)
- **Data URL**: [https://lab.data.ca.gov/dataset/legislative-districts-in-california](https://lab.data.ca.gov/dataset/legislative-districts-in-california)

The district boundaries are the official boundaries approved by the California Citizens Redistricting Commission following the 2020 United States Census.

## What's New in Version 3.0

- ✅ **Uses California's official Open Data** - No third-party APIs
- ✅ **No API key required** - Works immediately after installation
- ✅ **More reliable** - Queries official government data sources
- ✅ **Always up-to-date** - Uses the current official district boundaries
- ✅ **Simpler setup** - Just install and use

## Finding Your Representatives

The plugin shows you your district numbers. To find your actual representatives:

**Assembly Members**: Visit [https://www.assembly.ca.gov/assemblymembers](https://www.assembly.ca.gov/assemblymembers)

**State Senators**: Visit [https://www.senate.ca.gov/senators](https://www.senate.ca.gov/senators)

## Files Included

- `ca-legislator-lookup.php` - Main plugin file
- `assets/style.css` - Styling for the form and results
- `assets/script.js` - JavaScript for form submission and display
- `README.md` - This file

## Requirements

- WordPress 5.0 or higher
- PHP 7.0 or higher
- Site must be able to make external HTTP requests to:
  - OpenStreetMap (for geocoding)
  - California's ArcGIS server (for district data)

## Privacy

This plugin sends user-entered addresses to:
1. OpenStreetMap's Nominatim service (to convert addresses to coordinates)
2. California Department of Education's ArcGIS server (to query district boundaries)

No user data is stored by the plugin.

## Support

For issues:
- Verify the address is a valid California address
- Check that your WordPress site can make external HTTP requests
- Check the browser console for any JavaScript errors

## License

GPL v2 or later

## Version

3.0.0

## Credits

Data provided by:
- California Department of Education
- California Citizens Redistricting Commission
- OpenStreetMap Contributors
