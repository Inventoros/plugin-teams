// Runtime UI bundle of the Microsoft Teams plugin.
//
// Inventoros imports dist/plugin.js while the plugin is active and calls this
// default export with an SDK scoped to the plugin (see the core guide,
// docs/PLUGIN_DEVELOPMENT.md, "The runtime bundle").
import './styles.css';
import Settings from './pages/Settings.vue';
import Rules from './pages/Rules.vue';
import DeliveryLog from './pages/DeliveryLog.vue';
import { installMessages } from './i18n.js';

export default function setup(plugin) {
    installMessages(plugin);

    // The pages register_page() names in TeamsPlugin.php.
    plugin.registerPage('Settings', Settings);
    plugin.registerPage('Rules', Rules);
    plugin.registerPage('DeliveryLog', DeliveryLog);
}
