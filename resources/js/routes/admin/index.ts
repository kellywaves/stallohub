import businesses from './businesses'
import orders from './orders'
import payments from './payments'
import subscriptionPayments from './subscription-payments'
import paymentEvents from './payment-events'
import payoutRequests from './payout-requests'

const admin = {
    businesses: Object.assign(businesses, businesses),
    orders: Object.assign(orders, orders),
    payments: Object.assign(payments, payments),
    subscriptionPayments: Object.assign(subscriptionPayments, subscriptionPayments),
    paymentEvents: Object.assign(paymentEvents, paymentEvents),
    payoutRequests: Object.assign(payoutRequests, payoutRequests),
}

export default admin