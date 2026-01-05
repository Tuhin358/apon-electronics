       <header class="app-topbar">
           <div class="page-container topbar-menu">
               <div class="d-flex align-items-center gap-2">

                   <!-- Brand Logo -->
                   <a href="index.html" class="logo">
                       <span class="logo-light">
                           <span class="logo-lg"><img src="assets/images/logo.png" alt="logo"></span>
                           <span class="logo-sm"><img src="assets/images/logo-sm.png" alt="small logo"></span>
                       </span>

                       <span class="logo-dark">
                           <span class="logo-lg"><img src="assets/images/logo-dark.png" alt="dark logo"></span>
                           <span class="logo-sm"><img src="assets/images/logo-sm.png" alt="small logo"></span>
                       </span>
                   </a>

                   <!-- Sidebar Menu Toggle Button -->
                   <button class="sidenav-toggle-button btn-icon rounded-circle btn btn-light">
                       <i class="ti ti-menu-2 fs-22"></i>
                   </button>

                   <!-- Horizontal Menu Toggle Button -->
                   <button class="topnav-toggle-button px-2" data-bs-toggle="collapse"
                       data-bs-target="#topnav-menu-content">
                       <i class="ti ti-menu-2 fs-22"></i>
                   </button>

                   <!-- Button Trigger Search Modal -->
                   <div class="topbar-search text-muted d-none d-xl-flex gap-2 align-items-center"
                       data-bs-toggle="modal" data-bs-target="#searchModal" type="button">
                       <span class="me-2 fs-12 fw-medium">Search something..</span>
                       <i class="ti ti-search fs-18 ms-auto"></i>
                   </div>


               </div>

               <div class="d-flex align-items-center gap-2">

                   <!-- Search for small devices -->
                   <div class="topbar-item d-flex d-xl-none">
                       <button class="topbar-link" data-bs-toggle="modal" data-bs-target="#searchModal" type="button">
                           <i class="ti ti-search fs-22"></i>
                       </button>
                   </div>



                   <!-- Button Trigger Customizer Offcanvas -->
                   <div class="topbar-item d-none d-sm-flex">
                       <button class="topbar-link" data-bs-toggle="offcanvas" data-bs-target="#theme-settings-offcanvas"
                           type="button">
                           <i class="ti ti-settings fs-22"></i>
                       </button>
                   </div>

                   <!-- Light/Dark Mode Button -->
                   <div class="topbar-item d-none d-sm-flex">
                       <button class="topbar-link" id="light-dark-mode" type="button">
                           <i class="ti ti-moon fs-22"></i>
                       </button>
                   </div>


                   @php
                       $user = Auth::user();
                   @endphp
                   <!-- User Dropdown -->
                   <div class="topbar-item nav-user">
                       <div class="dropdown">
                           <a class="topbar-link dropdown-toggle drop-arrow-none px-2" data-bs-toggle="dropdown"
                               data-bs-offset="0,19" type="button" aria-haspopup="false" aria-expanded="false">
                               <img src="{{ $user->avatar ? asset($user->avatar) : asset('assets/images/default-avatar.png') }}"
                                   style="height: 32px;width: 32px" class="rounded-circle me-lg-2 d-flex object-cover"
                                   alt="user-image">
                               <span class="d-lg-flex flex-column gap-1 d-none">
                                   <h5 class="my-0 fs-13 fw-semibold">{{ $user->name }}</h5>
                               </span>
                               <i class="ti ti-chevron-down d-none d-lg-block align-middle ms-2"></i>
                           </a>
                           <div class="dropdown-menu dropdown-menu-end">
                               <!-- item-->
                               <div class="dropdown-header noti-title">
                                   <h6 class="text-overflow m-0">Welcome !</h6>
                               </div>

                               <!-- item-->
                               <a href="{{ route('admin.profile') }}" class="dropdown-item">
                                   <i class="ti ti-user-hexagon me-1 fs-17 align-middle"></i>
                                   <span class="align-middle">My Account</span>
                               </a>



                               <!-- item-->
                               <a href="javascript:void(0);" class="dropdown-item">
                                   <i class="ti ti-lifebuoy me-1 fs-17 align-middle"></i>
                                   <span class="align-middle">Tutorial</span>
                               </a>


                               <!-- item-->
                               <form action="{{ route('logout') }}" method="POST">
                                   @csrf
                                   <button type="submit" class="dropdown-item active fw-semibold text-danger"
                                       style="background:none; border:none; width:100%; text-align:left;">
                                       <i class="ti ti-logout me-1 fs-17 align-middle"></i>
                                       <span class="align-middle">Sign Out</span>
                                   </button>
                               </form>
                           </div>
                       </div>
                   </div>
               </div>
           </div>
       </header>
