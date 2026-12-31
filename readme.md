# Radio Buttons for Taxonomies

Replace the default taxonomy boxes with a custom metabox that uses radio buttons... effectively limiting each post to a single term in that taxonomy. 

On the settings page, choose which taxonomies use radio buttons, and which of those are required before a post can be published. It works in the block editor, the classic editor, quick edit and bulk edit.

Originally based on the the [class by Stephen Harris](https://github.com/stephenh1988/Radio-Buttons-for-Taxonomies)

## Settings

Go to **Settings > Radio Buttons for Taxonomies**:

- **Enable** switches a taxonomy to radio buttons.
- **Required** hides the "No term" option and blocks publishing until a term is chosen. Drafts can still be saved. If the taxonomy has a default term, the default is used instead.
- **Set in code** means a filter controls the setting, so it can't be changed on the page. The filters are `radio_buttons_for_taxonomies_active_taxonomies` and `radio_buttons_for_taxonomies_required_taxonomies`.

## Quickstart

This is a developmental repo and must be "built" in order to run the plugin from this repo. Before activating `trunk` in your WordPress environment, remember to install dependencies and generate CSS/JS assets:

```
npm install && npm run build
```

### Even quicker start

|[Download latest release](https://github.com/helgatheviking/radio-buttons-for-taxonomies/releases/latest)|
|---|
