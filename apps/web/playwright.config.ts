import { defineConfig } from "@playwright/test";

const baseURL = "http://127.0.0.1:3179";

export default defineConfig({
  testDir: "./tests",
  workers: 1,
  timeout: 60000,
  use: {
    baseURL,
    timezoneId: "Africa/Lagos",
    reducedMotion: "reduce",
    launchOptions: {
      executablePath: process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH,
    },
  },
  webServer: {
    command: "npm run start -- --hostname 127.0.0.1 --port 3179",
    url: baseURL,
    timeout: 120000,
  },
});
