import { DurableObject } from 'cloudflare:workers';

const DAY_MS = 86_400_000;
const MAX_DAILY_NEURONS = 8_000;

export class Budget extends DurableObject {
  async reserve(cost, countRequest) {
    const now = Date.now();
    const day = Math.floor(now / DAY_MS);
    return this.ctx.storage.transaction(async storage => {
      const state = (await storage.get('image-budget')) ?? {};
      const current = state.day === day ? state : { day, neurons: 0, recent: [] };
      const recent = current.recent.filter(time => now - time < 60_000);
      if (countRequest && recent.length >= 3) return 'rate';
      if (current.neurons + cost > MAX_DAILY_NEURONS) return 'quota';
      if (countRequest) recent.push(now);
      await storage.put('image-budget', { day, neurons: current.neurons + cost, recent });
      return 'ok';
    });
  }

  async stop() {
    const day = Math.floor(Date.now() / DAY_MS);
    await this.ctx.storage.put('image-budget', { day, neurons: MAX_DAILY_NEURONS, recent: [] });
  }

  async reserveRegistration() {
    const now = Date.now();
    const hour = Math.floor(now / 3_600_000);
    return this.ctx.storage.transaction(async storage => {
      const existing = await storage.get('registrations');
      const count = existing?.hour === hour ? existing.count : 0;
      if (count >= 20) return false;
      await storage.put('registrations', { hour, count: count + 1 });
      return true;
    });
  }
}
