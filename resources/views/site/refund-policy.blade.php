@extends('sitelayouts.layout')
@section('content')
<section class="inner-header">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <h1>Refund Policy</h1>
            </div>
        </div>
    </div>
</section>

<section class="breadcrumb">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Refund Policy</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</section>
<section class="page-content">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <h6 aria-level="2">Refund Policy</h6>
                <ul>
                    <li>We have a strict no-refund policy for our library management software.</li>
                    <li>Refunds will only be considered in critical circumstances, such as:
                        <ul>
                            <li>Major technical issues that cannot be resolved by our support team.</li>
                            <li>Failure of the software to function as described on our website.</li>
                        </ul>
                    </li>
                    <li>All refund requests must be reviewed and approved by our team.</li>
                    <li>To request a refund under exceptional circumstances, please contact us at <a href="mailto:[Insert Email Address]">[Insert Email Address]</a>.</li>
                </ul>

            </div>
        </div>
    </div>
</section> F
@endsection