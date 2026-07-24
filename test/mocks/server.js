import { setupServer } from 'msw/node';

// Tests add request handlers with server.use(...) for the scenario under test.
export const server = setupServer();
