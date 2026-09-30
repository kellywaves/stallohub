import businesses from './businesses'
import payments from './payments'
import paymentEvents from './payment-events'

const admin = {
    businesses: Object.assign(businesses, businesses),
    payments: Object.assign(payments, payments),
    paymentEvents: Object.assign(paymentEvents, paymentEvents),
}

export default admin