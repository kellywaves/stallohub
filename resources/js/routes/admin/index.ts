import businesses from './businesses'
import orders from './orders'
import payments from './payments'
import subscriptionPayments from './subscription-payments'
import senderIds from './sender-ids'
import broadcasts from './broadcasts'
import paymentEvents from './payment-events'
import payoutRequests from './payout-requests'
import orderPayouts from './order-payouts'

const admin = {
    businesses: Object.assign(businesses, businesses),
    orders: Object.assign(orders, orders),
    payments: Object.assign(payments, payments),
    subscriptionPayments: Object.assign(subscriptionPayments, subscriptionPayments),
    senderIds: Object.assign(senderIds, senderIds),
    broadcasts: Object.assign(broadcasts, broadcasts),
    paymentEvents: Object.assign(paymentEvents, paymentEvents),
    payoutRequests: Object.assign(payoutRequests, payoutRequests),
    orderPayouts: Object.assign(orderPayouts, orderPayouts),
}

export default admin