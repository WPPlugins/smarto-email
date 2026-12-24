const config = window.smartoEmail || {};

export default config;

export const builderUrl = ( id ) => config.urls.builder + id;
