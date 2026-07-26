<template>
  <div>
    <b-navbar toggleable="lg" type="dark" variant="info">
      <b-navbar-brand to="/">BigCommerce App</b-navbar-brand>
      <b-navbar-nav>
        <b-nav-item to="/">Home</b-nav-item>
        <b-nav-item to="/products">Products</b-nav-item>
        <b-nav-item to="/orders">Orders</b-nav-item>
      </b-navbar-nav>
    </b-navbar>
    <b-container class="mt-4">
      <router-view></router-view>
    </b-container>
  </div>
</template>

<script>
export default {
  name: 'App',
};
</script>
