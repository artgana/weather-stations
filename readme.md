# WebNorth Weather Stations WordPress Project

#### Technical Assessment by Igor Gana for WebNorth

This project implements a custom WordPress plugin "Weather Station Manager" that allows users to manage weather stations as Custom Post Types and display their current weather data on an interactive map.

## Technologies Used

*   **WordPress**: Core CMS platform.
*   **PHP**: Server-side logic for the plugin, including CPT registration, metadata handling, and API integration.
*   **Composer**: Dependency management for WordPress core, plugins, and the Underscores theme.
*   **JavaScript (ES6)**: Client-side logic for the interactive map.
*   **Leaflet.js**: Lightweight open-source JavaScript library for mobile-friendly interactive maps.
*   **OpenWeatherMap API**: External API used to fetch real-time weather data for each station.
*   **Underscores (_s)**: Starter theme used as the basis for the site's design.

## Features Implemented

1.  **Weather Station CPT**:
    *   Custom Post Type `weather_station` created to manage stations.
    *   Custom meta fields for **Latitude** and **Longitude**.
    *   **Read-only** `weather_data` field in the admin panel to store cached weather API responses.

2.  **Interactive Map**:
    *   Frontend map powered by Leaflet.js.
    *   Displays markers for all published weather stations.
    *   Clicking a marker fetches and displays current weather data (Temperature in C/F, Pressure, Humidity) via AJAX.

3.  **Shortcode**:
    *   `[weather_station_map]`: Embeds the interactive map on any page.
    *   Automatically creates a **Map** page with this shortcode upon plugin activation.

4.  **Weather Data Integration**:
    *   Fetches real-time data from OpenWeatherMap.
    *   **Caching**: Caches API responses for 24 hours to minimize API calls and improve performance.

5.  **Automation & Setup**:
    *   **Demo Data**: Automatically generates 5 demo weather stations near Copenhagen upon plugin activation (if no stations exist).
    *   **Theme & Plugins**: Automatically activates the **Underscores** theme and required plugins (**Classic Editor**) upon activation.

## Installation & Setup

1.  **Clone the repository**:
    ```bash
    git clone <repository_url>
    cd webnorth-test-task.local
    ```

2.  **Install Dependencies**:
    Run composer to install WordPress core, themes, and plugins.
    ```bash
    composer install
    ```

3.  **Database Setup**:
    *   Create a MySQL database for the project.
    *   Run the WordPress installer.

4.  **Activate Plugin**:
    *   Log in to the WordPress Admin.
    *   Go to **Plugins** and activate **Weather Station Manager**.
    *   **Note**: Activation will automatically switch the theme to Underscores, create demo data, and set up the Map page.

5.  **View Map**:
    *   Visit the `/map` page on your site to see the result.

---
*(c) Feb 2025 - Igor Gana*