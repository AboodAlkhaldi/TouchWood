/*
| Which skeleton a page being opened gets, from its address (resources/js/lib/skeleton-shape.ts; shop-design.md §19).
| Run by tests/Frontend/run.mjs, inside the PHP suite (tests/Architecture/FrontendUnitTest.php).
*/

import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { skeletonShape } from '@/lib/skeleton-shape';

describe('the shop', () => {
    it('gives each page its shape, after the store and the language', () => {
        assert.equal(skeletonShape('/sa/ar'), 'home');
        assert.equal(skeletonShape('/sa/en/'), 'home');
        assert.equal(skeletonShape('/sa/ar/categories/handles'), 'cards');
        assert.equal(skeletonShape('/sa/ar/brands/touchwood'), 'cards');
        assert.equal(skeletonShape('/sa/ar/search'), 'cards');
        assert.equal(skeletonShape('/sa/ar/account/wishlist'), 'cards');
        assert.equal(skeletonShape('/sa/ar/products/led-driver'), 'product');
        assert.equal(skeletonShape('/sa/ar/cart'), 'cart');
        assert.equal(skeletonShape('/sa/ar/checkout'), 'cart');
        assert.equal(skeletonShape('/sa/ar/account'), 'page');
        assert.equal(skeletonShape('/sa/ar/policies/terms'), 'page');
    });
});

describe('the panel', () => {
    it('draws a list, or a form for a new, edited or single record', () => {
        assert.equal(skeletonShape('/admin'), 'list');
        assert.equal(skeletonShape('/admin/products'), 'list');
        assert.equal(skeletonShape('/admin/coupons/new'), 'form');
        assert.equal(skeletonShape('/admin/products/01m82e6j1yxk4dwjgqwfs05067'), 'form');
        assert.equal(skeletonShape('/admin/orders/42'), 'form');
        assert.equal(skeletonShape('/admin/content/campaigns/01m82e6j1yxk4dwjgqwfs05067/edit'), 'form');
    });
});
