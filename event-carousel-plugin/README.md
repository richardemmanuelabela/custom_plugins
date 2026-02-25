# Event Carousel Cards Pro UI

WordPress plugin that displays event cards in a Swiper carousel. Includes drag-drop sorting, duplicate, and full admin UI.

## Installation

1. Copy the `event-carousel-plugin` folder to `wp-content/plugins/`
2. Activate the plugin in WordPress admin

## Usage

Add the shortcode to any page or post:

```
[event_carousel]
```

## Features

- **Event Cards** – Custom post type with date, description, thumbnail, and CTA button
- **Categories** – Optional taxonomy for organizing events
- **Carousel** – Swiper.js carousel with arrows, pagination, and responsive breakpoints
- **Drag & Drop** – Reorder events on the admin list screen
- **Duplicate** – One-click copy of an event from the list

## Structure

```
event-carousel-plugin/
├── event-carousel-cards.php     # Main plugin file
├── README.md
├── assets/
│   ├── css/                     # Frontend and admin styles
│   └── js/                      # Swiper init and sortable
└── includes/
    ├── post-type/               # ecc_event and ecc_category
    ├── meta/                    # Event meta fields
    ├── admin/                   # Sort order, duplicate, admin assets
    └── carousel/                # Shortcode and frontend output
```

## Requirements

- WordPress 5.0+
- PHP 7.4+
