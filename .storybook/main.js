/** @type { import('@storybook/html-vite').StorybookConfig } */
const config = {
  "stories": [
    "../archive/design/stories/**/*.mdx",
    "../archive/design/stories/**/*.stories.@(js|jsx|mjs|ts|tsx)"
  ],
  "staticDirs": [
    "../public"
  ],
  "addons": [
    "@chromatic-com/storybook",
    "@storybook/addon-vitest",
    "@storybook/addon-a11y",
    "@storybook/addon-docs"
  ],
  "framework": "@storybook/html-vite",
  async viteFinal(config) {
    config.server = config.server || {};
    config.server.allowedHosts = true;
    config.server.cors = true;
    config.server.headers = {
      'Access-Control-Allow-Origin': '*',
      'Access-Control-Allow-Methods': 'GET, POST, OPTIONS',
      'Access-Control-Allow-Headers': '*',
    };
    return config;
  }
};
export default config;
