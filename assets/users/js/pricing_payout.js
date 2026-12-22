(function (root, factory) {
  const api = factory();

  if (typeof module === 'object' && module.exports) {
    module.exports = api;
  }

  if (root) {
    root.ShareMyBagPricing = api;
  }
})(typeof window !== 'undefined' ? window : globalThis, function () {
  function payoutRateForCategory(category, rates) {
    if (category === 'Laptop') {
      return rates.premiumLaptop;
    }

    if (
      category === 'Documents/Small Electronics' ||
      category === 'Documents/Electronics' ||
      category === 'Gold'
    ) {
      return rates.premiumSmall;
    }

    if (
      category === 'Fish/Medicine' ||
      category === 'Fish/Meat' ||
      category === 'Medication'
    ) {
      return rates.special;
    }

    return rates.normal;
  }

  function calculateConfiguredTravellerCommission(items, rates) {
    const total = items.reduce(function (commission, item) {
      const size = Number(item.size) || 0;
      if (size <= 0) {
        return commission;
      }

      return commission + payoutRateForCategory(item.category, rates) * size;
    }, 0);

    return Number(total.toFixed(2));
  }

  // The price of one Royal Mail service, or null when it can't carry the items.
  // Keep in step with royal_mail_price() in app_helper.php, which has the final say.
  function royalMailPrice(items, bands) {
    let weight = 0;
    let laptops = 0;
    let small = 0;
    items.forEach(function (item) {
      const size = Number(item.size) || 0;
      weight += size;
      if (item.category === 'Laptop') laptops += size;
      else if (['Documents/Small Electronics', 'Documents/Electronics', 'Gold'].includes(item.category)) small += size;
    });
    if (weight <= 0) return null;
    weight += laptops;
    if (laptops > 0 || small > 1) weight = Math.max(3, weight);
    const parcels = weight > 15 ? Math.ceil(weight / 10) : 1;
    if (parcels > 1) {
      return bands[10] ? { price: Number((parcels * bands[10]).toFixed(2)), parcels: parcels } : null;
    }
    const top = Object.keys(bands).map(Number).sort(function (a, b) { return a - b; })
      .find(function (max) { return weight <= max; });
    return top ? { price: Number(bands[top]), parcels: 1 } : null;
  }

  return {
    calculateConfiguredTravellerCommission,
    royalMailPrice,
  };
});
