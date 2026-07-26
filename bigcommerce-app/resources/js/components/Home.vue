<template>
  <div>
    <h1>BigCommerce Dashboard</h1>
    <b-row class="mt-4">
      <b-col md="4">
        <b-card title="Total Products" class="mb-4">
          <b-card-text class="d-flex align-items-center justify-content-between">
            <b-icon-box-seam font-scale="3"></b-icon-box-seam>
            <h2 class="text-center">{{ productsCount }}</h2>
          </b-card-text>
        </b-card>
      </b-col>
      <b-col md="4">
        <b-card title="Total Orders" class="mb-4">
          <b-card-text class="d-flex align-items-center justify-content-between">
            <b-icon-archive font-scale="3"></b-icon-archive>
            <h2 class="text-center">{{ ordersCount }}</h2>
          </b-card-text>
        </b-card>
      </b-col>
      <b-col md="4">
        <b-card title="Total Customers" class="mb-4">
          <b-card-text class="d-flex align-items-center justify-content-between">
            <b-icon-person-lines-fill font-scale="3"></b-icon-person-lines-fill>
            <h2 class="text-center">{{ customersCount }}</h2>
          </b-card-text>
        </b-card>
      </b-col>
    </b-row>
    <b-row>
      <b-col>
        <b-card title="Recent Activity" class="mb-4">
          <b-card-text>
            <b-list-group>
              <b-list-group-item v-for="activity in recentActivity" :key="activity.id">
                {{ activity.description }}
              </b-list-group-item>
            </b-list-group>
          </b-card-text>
        </b-card>
      </b-col>
    </b-row>
  </div>
</template>

<script>
import axios from 'axios';

export default {
  name: 'Home',
  data() {
    return {
      productsCount: 0,
      ordersCount: 0,
      customersCount: 0,
      recentActivity: [],
    };
  },
  mounted() {
    // TODO: Replace with real API calls
    this.productsCount = 1234;
    this.ordersCount = 567;
    this.customersCount = 890;
    this.recentActivity = [
      { id: 1, description: 'Order #1234 placed' },
      { id: 2, description: 'New product "Awesome Widget" added' },
      { id: 3, description: 'Customer "John Doe" registered' },
    ];

    // axios.get('/api/products-count').then(response => {
    //   this.productsCount = response.data.count;
    // });
    // axios.get('/api/orders-count').then(response => {
    //   this.ordersCount = response.data.count;
    // });
    // axios.get('/api/customers-count').then(response => {
    //   this.customersCount = response.data.count;
    // });
    // axios.get('/api/recent-activity').then(response => {
    //   this.recentActivity = response.data;
    // });
  },
};
</script>
