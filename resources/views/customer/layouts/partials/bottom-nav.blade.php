<nav class="customer-bottom-nav">
    <a href="{{ route('customer.dashboard') }}" class="{{ request()->routeIs('customer.dashboard') ? 'active' : '' }}">
        <i class="mdi mdi-home"></i>
        <span>Dashboard</span>
    </a>
    <a href="{{ route('customer.plans.index') }}" class="{{ request()->routeIs('customer.plans.*') ? 'active' : '' }}">
        <i class="mdi mdi-cart-plus"></i>
        <span>Buy Plans</span>
    </a>
    <a href="{{ route('customer.ready-to-sell.index') }}" class="{{ request()->routeIs('customer.ready-to-sell.*', 'customer.direct-orders.*', 'customer.direct-sale.*') ? 'active' : '' }}">
        <i class="mdi mdi-storefront"></i>
        <span>Buy Gold</span>
    </a>
    <a href="{{ route('customer.my-plans.index') }}" class="{{ request()->routeIs('customer.my-plans.*') ? 'active' : '' }}">
        <i class="mdi mdi-wallet"></i>
        <span>My Plans</span>
    </a>
    <a href="{{ route('customer.payments.index') }}" class="{{ request()->routeIs('customer.payments.*', 'customer.emi.*', 'customer.certificates.*') ? 'active' : '' }}">
        <i class="mdi mdi-cash-multiple"></i>
        <span>Payments</span>
    </a>
    <a href="{{ route('customer.deliveries.index') }}" class="{{ request()->routeIs('customer.deliveries.*') ? 'active' : '' }}">
        <i class="mdi mdi-truck-delivery"></i>
        <span>Delivery</span>
    </a>
    <a href="{{ route('customer.profile.index') }}" class="{{ request()->routeIs('customer.profile.*') ? 'active' : '' }}">
        <i class="mdi mdi-account"></i>
        <span>Profile</span>
    </a>
</nav>
