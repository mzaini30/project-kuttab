const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

async function storage(os = 'android') {
  const context = vm.createContext({});
  const secure = new Map();
  const deletedLegacy = [];
  const mocks = {
    'react-native': { Platform: { OS: os } },
    'expo-secure-store': {
      WHEN_UNLOCKED_THIS_DEVICE_ONLY: 'device-only',
      getItemAsync: async (key) => secure.get(key) ?? null,
      setItemAsync: async (key, value, options) => {
        assert.equal(options.keychainAccessible, 'device-only');
        secure.set(key, value);
      },
      deleteItemAsync: async (key) => { secure.delete(key); },
    },
    '@react-native-async-storage/async-storage': {
      default: { removeItem: async (key) => deletedLegacy.push(key) },
    },
  };
  const module = new vm.SourceTextModule(fs.readFileSync('src/services/tokenStorage.js', 'utf8'), { context });
  await module.link((name) => {
    const values = mocks[name];
    assert.ok(values, `Unexpected import: ${name}`);
    return new vm.SyntheticModule(Object.keys(values), function () {
      for (const [key, value] of Object.entries(values)) this.setExport(key, value);
    }, { context });
  });
  await module.evaluate();
  return { api: module.namespace, secure, deletedLegacy };
}

test('native token uses protected storage and is removed on logout', async () => {
  const { api, secure, deletedLegacy } = await storage();
  assert.equal(await api.getToken(), null);
  await api.setToken('secret-token');
  assert.equal(await api.getToken(), 'secret-token');
  assert.equal(secure.size, 1);
  await api.clearToken();
  assert.equal(await api.getToken(), null);
  assert.equal(secure.size, 0);
  assert.ok(deletedLegacy.every((key) => key === '@homeschooling_token'));
});

test('web token remains in memory and is lost when a new application instance loads', async () => {
  const { api, secure } = await storage('web');
  await api.setToken('web-token');
  assert.equal(await api.getToken(), 'web-token');
  assert.equal(secure.size, 0);
  const reloaded = await storage('web');
  assert.equal(await reloaded.api.getToken(), null);
  await api.clearToken();
  assert.equal(await api.getToken(), null);
});
