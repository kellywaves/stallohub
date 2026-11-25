import businesses from './businesses'
import payments from './payments'
import paymentEvents from './payment-events'
import payoutRequests from './payout-requests'

const admin = {
    businesses: Object.assign(businesses, businesses),
    payments: Object.assign(payments, payments),
    paymentEvents: Object.assign(paymentEvents, paymentEvents),
    payoutRequests: Object.assign(payoutRequests, payoutRequests),
}

export default admin