# Upgrade guide

## 4.x → 5.0

5.0 is new code: the messages are made by `rasuvaeff/ab-testing-outbox`, and this
package only binds them. Require `rasuvaeff/yii3-ab-testing` ^3.0, remove
`aggregateIdSecret` and the other params of 4.x, and replace
`AbTestingClickHouseRoutes::map()` with `(new AnalyticsSchema())->routes()` of
`rasuvaeff/ab-testing-clickhouse`. Before the upgrade let the exporter deliver what is
in the outbox: messages of the types `ab.exposure` and `ab.conversion` have no route in
5.0, the new types are `ab.exposure.v1`, `ab.conversion.v1` and `ab.refund.v1`.

An application that needs none of this stays on `^4`.
